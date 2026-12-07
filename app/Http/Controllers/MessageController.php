<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use App\Events\MessageSent;
use App\Events\MessageRead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MessageController extends Controller
{
    /**
     * Get chat history between auth user and another user
     */
    public function getHistory($userId)
    {
        $authId = Auth::id();

        $messages = Message::with('sender')
            ->where(function ($query) use ($authId, $userId) {
                $query->where('sender_id', $authId)->where('receiver_id', $userId);
            })
            ->orWhere(function ($query) use ($authId, $userId) {
                $query->where('sender_id', $userId)->where('receiver_id', $authId);
            })
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($messages);
    }

    /**
     * Send a new message and/or attachment (JPG, PNG, WEBP, GIF, HEIC, PDF, Word, Excel, etc.)
     */
    public function store(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'content' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|max:20480|mimes:jpg,jpeg,png,gif,webp,bmp,svg,heic,heif,pdf,doc,docx,xls,xlsx,csv,txt',
        ], [
            'attachment.max' => 'El archivo adjunto no debe superar los 20 MB.',
            'attachment.mimes' => 'Formato no permitido. Podés enviar imágenes (JPG, PNG, WEBP, GIF, HEIC), PDF, Word, Excel o TXT.',
        ]);

        if (empty(trim((string)$request->content)) && !$request->hasFile('attachment')) {
            return response()->json(['error' => 'Escribí un mensaje o seleccioná una imagen/archivo para enviar.'], 422);
        }

        $path = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $origName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', mb_substr($origName, 0, 45)) ?: 'adjunto';
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
            $storedName = date('Ymd_His') . '_' . substr( uniqid(), -5 ) . '__' . $safeBase . '.' . $ext;
            $path = $file->storeAs('chat_attachments', $storedName, 'public');
        }

        $message = Message::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $request->receiver_id,
            'content' => $request->content,
            'attachment_path' => $path,
            'is_read' => false,
        ]);

        try {
            broadcast(new MessageSent($message))->toOthers();
        } catch (\Exception $e) {
            // Silently ignore if Reverb WebSocket server is not running on shared hosting
        }

        return response()->json(['status' => 'Message sent', 'message' => $message->load('sender')]);
    }

    /**
     * Streams chat attachment (image, PDF, Office doc) directly from Laravel storage
     * so shared hostings without public/storage symlink never return 403/404.
     */
    public function attachment(Request $request, Message $message)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            abort(401);
        }

        if ($message->sender_id !== $authUser->id && $message->receiver_id !== $authUser->id && !$authUser->hasRole('administrador')) {
            abort(403, 'No autorizado para ver este adjunto.');
        }

        if (!$message->attachment_path || !Storage::disk('public')->exists($message->attachment_path)) {
            abort(404, 'Archivo adjunto no encontrado.');
        }

        $fullPath = Storage::disk('public')->path($message->attachment_path);
        $basename = basename($message->attachment_path);
        // Extract clean original filename if formatted as YYYYMMDD_HHMMSS_xxxxx__OriginalName.ext
        $displayName = str_contains($basename, '__') ? substr($basename, strpos($basename, '__') + 2) : $basename;
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

        $mimeMap = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            'bmp'  => 'image/bmp',
            'svg'  => 'image/svg+xml',
            'heic' => 'image/heic',
            'pdf'  => 'application/pdf',
        ];
        $mime = $mimeMap[$ext] ?? (mime_content_type($fullPath) ?: 'application/octet-stream');
        $isInline = str_starts_with($mime, 'image/') || $mime === 'application/pdf';

        if ($request->boolean('download') || !$isInline) {
            return response()->download($fullPath, $displayName, ['Content-Type' => $mime]);
        }

        return response()->file($fullPath, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . addslashes($displayName) . '"',
            'Cache-Control'       => 'private, max-age=86400',
        ]);
    }

    /**
     * Legacy URL fallback for /storage/chat_attachments/{filename}
     */
    public function attachmentByFilename(Request $request, string $filename)
    {
        $safeFile = basename($filename);
        $message = Message::where('attachment_path', 'chat_attachments/' . $safeFile)->first();
        if ($message) {
            return $this->attachment($request, $message);
        }
        abort(404);
    }

    public function markRead(Request $request)
    {
        $request->validate(['sender_id' => 'required|exists:users,id']);

        $authId = Auth::id();
        $senderId = $request->sender_id;

        $updated = Message::where('sender_id', $senderId)
            ->where('receiver_id', $authId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        if ($updated > 0) {
            try {
                broadcast(new MessageRead($authId, $senderId))->toOthers();
            } catch (\Exception $e) {}
        }

        $unreadCount = Message::where('receiver_id', $authId)->where('is_read', false)->count();

        return response()->json(['status' => 'success', 'unread_count' => $unreadCount]);
    }

    /**
     * Poll incoming unread messages for real-time Intercomunicador auto-popup across computers
     */
    public function pollIncoming(Request $request)
    {
        $authId = Auth::id();
        $afterId = (int)$request->query('after_id', 0);

        $unreadQuery = Message::with('sender:id,name')
            ->where('receiver_id', $authId)
            ->where('is_read', false)
            ->orderBy('id', 'asc');

        if ($afterId > 0) {
            $unreadQuery->where('id', '>', $afterId);
        }

        $newMessages = $unreadQuery->get();
        $totalUnread = Message::where('receiver_id', $authId)->where('is_read', false)->count();
        $maxId = (int)(Message::where('receiver_id', $authId)->max('id') ?? 0);

        return response()->json([
            'unread_count' => $totalUnread,
            'max_id' => $maxId,
            'messages' => $newMessages,
        ]);
    }
}
