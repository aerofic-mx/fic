<?php
// src/Servicios/EmailService.php

class EmailService {
    
    /**
     * Simula el envío de un correo con adjunto.
     * En un entorno real, aquí usarías PHPMailer con las credenciales de env.php
     */
    public function sendTicket($toEmail, $userName, $pdfContent, $fileName) {
        // 1. Log de simulación (Para que veas que "funciona" en XAMPP sin configurar SMTP)
        $logFile = __DIR__ . '/../../email_log.txt';
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] Enviando correo a: $toEmail. Asunto: Tus Boletos AeroFic. Adjunto: $fileName\n";
        
        file_put_contents($logFile, $logEntry, FILE_APPEND);

        // 2. Aquí iría la lógica real con PHPMailer:
        /*
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $env['SMTP_HOST'];
        $mail->addAddress($toEmail);
        $mail->addStringAttachment($pdfContent, $fileName);
        $mail->send();
        */

        return true;
    }
}
?>