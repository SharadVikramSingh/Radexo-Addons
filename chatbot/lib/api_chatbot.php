<?php

/** Question of a visitor, sent by the chat window. */
class rex_api_chatbot extends rex_api_function
{
    protected $published = true;

    public function execute(): never
    {
        rex_response::cleanOutputBuffers();
        rex_response::sendCacheControl('no-store');
        $clang = rex_get('clang', 'int');
        // other websites cannot send this header, so they cannot use up the limits
        if ('post' !== rex_request_method() || '1' !== rex_server('HTTP_X_CHATBOT', 'string') || !chatbot::setting('active') || !rex_clang::exists($clang)) {
            rex_response::setStatus(rex_response::HTTP_FORBIDDEN);
            rex_response::sendJson(['type' => 'error', 'html' => '']);
            exit;
        }
        rex_clang::setCurrentId($clang);
        try {
            $history = array_values(array_filter(rex_post('history', 'array', []), is_string(...)));
            $history = array_map(static fn (string $line) => mb_substr($line, 0, 600), array_slice($history, -6));
            $reply = chatbot::reply(rex_post('question', 'string'), $clang, rex_post('answer', 'int'), rex_post('ask_ai', 'bool'), rex_post('ai_ok', 'string'), $history);
        } catch (Throwable $e) {
            rex_logger::logException($e);
            $reply = ['type' => 'error', 'html' => chatbot::html(chatbot::fixed('error', $clang))];
        }
        rex_response::sendJson($reply);
        exit;
    }
}
