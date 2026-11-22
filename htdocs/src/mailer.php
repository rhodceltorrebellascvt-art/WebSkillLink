<?php
/** PHPMailer is installed with Composer on the hosting server; PHP mail() is an explicit backup. */
function send_skilllink_email(string $to, string $subject, string $body): bool
{
    if (!filter_var($to,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Invalid recipient.');
    $transport = config('MAIL_TRANSPORT','smtp');
    if ($transport === 'log') {
        if (is_production()) throw new RuntimeException('Local log transport is forbidden in production.');
        $file=dirname(__DIR__).'/storage/local-mail.log';
        file_put_contents($file, date('c')." TO: {$to}\nSUBJECT: {$subject}\n{$body}\n\n", FILE_APPEND | LOCK_EX);
        @chmod($file,0600);
        return true;
    }
    $from=config('MAIL_FROM');
    if (!filter_var($from,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('MAIL_FROM is missing or invalid.');
    if ($transport === 'php_mail') {
        if (!function_exists('mail')) throw new RuntimeException('PHP mail() is unavailable.');
        $headers=['From: SkillLink <'.$from.'>','MIME-Version: 1.0','Content-Type: text/plain; charset=UTF-8'];
        return mail($to,$subject,$body,implode("\r\n",$headers));
    }
    if ($transport !== 'smtp') throw new RuntimeException('Invalid mail transport.');
    $autoload=dirname(__DIR__).'/vendor/autoload.php';
    if (!is_file($autoload)) throw new RuntimeException('PHPMailer not installed. Run composer install.');
    require_once $autoload;
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host=config('SMTP_HOST');
    $mail->Port=(int)config('SMTP_PORT','587');
    $mail->SMTPAuth=config('SMTP_USER') !== '';
    $mail->Username=config('SMTP_USER');
    $mail->Password=config('SMTP_PASS');
    $mail->SMTPSecure=strtolower(config('SMTP_ENCRYPTION','tls')) === 'ssl'
        ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet='UTF-8';
    $mail->Timeout=12;
    $mail->setFrom($from,config('MAIL_FROM_NAME','SkillLink'));
    $mail->addAddress($to);
    $mail->Subject=$subject;
    $mail->Body=$body;
    $mail->isHTML(false);
    return $mail->send();
}
