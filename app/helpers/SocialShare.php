<?php
class SocialShare {
    
    public static function getFacebookShareUrl($url, $title = '') {
        $encoded_url = urlencode($url);
        return "https://www.facebook.com/sharer/sharer.php?u={$encoded_url}";
    }
    
    public static function getTwitterShareUrl($url, $text = '') {
        $encoded_url = urlencode($url);
        $encoded_text = urlencode($text);
        return "https://twitter.com/intent/tweet?url={$encoded_url}&text={$encoded_text}";
    }
    
    public static function getWhatsAppShareUrl($text, $url = '') {
        $message = $text . ' ' . $url;
        $encoded = urlencode($message);
        return "https://wa.me/?text={$encoded}";
    }
    
    // Nota: Instagram no permite compartir vía URL directamente desde web
    // Se puede usar el botón para copiar enlace o mostrar QR
    public static function getInstagramMessage($url) {
        return "Para compartir en Instagram, copia este enlace: " . $url;
    }
}
?>
