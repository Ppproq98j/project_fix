<?php
require "database.php";
require "vendor/autoload.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

date_default_timezone_set('Asia/Jakarta');
$today = date("Y-m-d");
$tomorrow = date("Y-m-d", strtotime("+1 day"));

// Ambil deadline yang perlu diingatkan
$sql = "SELECT d.*, u.email 
        FROM deadlines d 
        JOIN users u ON d.user_id = u.id
        WHERE 
            (d.due_date = ? AND d.reminder_sent_h0 = 0)
            OR
            (d.due_date = ? AND d.reminder_sent_h1 = 0)";
            
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $today, $tomorrow);
$stmt->execute();
$data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

foreach ($data as $d) {

    $mail = new PHPMailer(true);
    try {
        // SMTP
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = '089647739129aa@gmail.com';
        $mail->Password = 'jsda fzja lgxk mrwj';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // Penerima
        $mail->setFrom('089647739129aa@gmail.com', 'Deadline Reminder');
        $mail->addAddress($d['email']);

        // Pesan
        $judul = $d['title'];
        $tgl = $d['due_date'];

        if ($d['due_date'] == $tomorrow) {
            $mail->Subject = "📌 Reminder H-1: $judul";
            $mail->Body = "Besok adalah batas waktu tugas: $judul\nDeadline: $tgl.";
            
            // tandai sudah kirim
            $update = $conn->prepare("UPDATE deadlines SET reminder_sent_h1 = 1 WHERE id = ?");
            $update->bind_param("i", $d['id']);
            $update->execute();
        }

        if ($d['due_date'] == $today) {
            $mail->Subject = "⏰ Reminder Hari-H: $judul";
            $mail->Body = "Hari ini adalah deadline tugas: $judul\nDeadline: $tgl.";

            $update = $conn->prepare("UPDATE deadlines SET reminder_sent_h0 = 1 WHERE id = ?");
            $update->bind_param("i", $d['id']);
            $update->execute();
        }

        $mail->send();

    } catch (Exception $e) {
        // optional debug
        // echo "Gagal: {$mail->ErrorInfo}";
    }
}

echo "Reminder selesai dijalankan.";
