<?php
// Nokopē šo failu kā config.php un pielāgo. config.php netiek likts git.
return [
    'db' => [
        // Lokāls XAMPP:   mysql:host=127.0.0.1;dbname=pc_part_picker;charset=utf8mb4   (lietotājs root, parole tukša)
        // Servera datu bāze no sava datora: host = servera DB adrese (nevis localhost), piem.
        //   mysql:host=mysql.tavs-serveris.lv;port=3306;dbname=TAVA_DB;charset=utf8mb4
        'dsn'  => 'mysql:host=195.122.28.153;dbname=pc_part_picker;charset=utf8mb4',
        'user' => 'root',
        'pass' => '!raitis2007',
    ],
    // Atstāj tukšu: adrese tiek noteikta automātiski. Norādi tikai, ja aiz starpniekservera adrese ir cita.
    'base_url'   => '',
    // true = e-pasti netiek sūtīti, bet ierakstīti storage/mail.log (XAMPP mail() nav iestatīts)
   'mail_dev'   => false,
    'smtp' => [
        'user' => 'valgums6@gmail.com',
        'pass' => 'psuilsmsqyvxdbwx',   // 16-character App Password
    ],
];
