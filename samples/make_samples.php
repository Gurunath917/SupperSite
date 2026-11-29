<?php

$text = "TRATTORIA BELLA ITALIA - DINNER MENU\n1428 N Milwaukee Ave, Chicago, IL 60622\nPhone: (312) 555-0199\nHours: Mon-Sun 11:30 AM - 10:00 PM\nEmail: contact@bellachicago.com\n\nANTIPASTI\nBruschetta Classica - $12.00\nGrilled artisan bread, heirloom tomatoes, fresh basil, garlic, aged balsamic.\n\nCalamari Fritti - $16.50\nWild-caught crispy squid, lemon herb aioli, spicy marinara.\n\nPRIMI PIATTI\nHandmade Tagliatelle Bolognese - $24.00\nSlow-braised beef and pork ragu, San Marzano tomatoes, Parmigiano-Reggiano.\n\nRavioli di Zucca - $22.00\nRoasted butternut squash ravioli, brown butter sage sauce, crushed amaretti.\n\nSECONDI\nPollo al Limone - $26.00\nPan-seared organic chicken breast, capers, white wine lemon butter, roasted fingerling potatoes.\n\nDOLCI\nClassic Tiramisu - $11.00\nEspresso-soaked ladyfingers, mascarpone cream, cocoa powder.";

$lines = explode("\n", $text);
$stream = "BT\n/F1 12 Tf\n15 TL\n50 740 Td\n";
foreach ($lines as $line) {
    if (trim($line) === '') {
        $stream .= "T*\n";
    } else {
        $clean = str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $line);
        $stream .= "(" . $clean . ") Tj\nT*\n";
    }
}
$stream .= "ET\n";
$len = strlen($stream);

$offsets = [];
$pdf = "%PDF-1.4\n";

$offsets[1] = strlen($pdf);
$pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

$offsets[2] = strlen($pdf);
$pdf .= "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";

$offsets[3] = strlen($pdf);
$pdf .= "3 0 obj\n<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 4 0 R >> >> /MediaBox [0 0 612 792] /Contents 5 0 R >>\nendobj\n";

$offsets[4] = strlen($pdf);
$pdf .= "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

$offsets[5] = strlen($pdf);
$pdf .= "5 0 obj\n<< /Length " . $len . " >>\nstream\n" . $stream . "endstream\nendobj\n";

$xrefOffset = strlen($pdf);
$pdf .= "xref\n0 6\n0000000000 65535 f \n";
for ($i = 1; $i <= 5; $i++) {
    $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
}
$pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF\n";

file_put_contents(__DIR__ . '/trattoria_bella_menu.pdf', $pdf);

// Also create a conflicting flyer text file to test conflict resolution!
$conflictingFlyer = <<<FLYER
TRATTORIA BELLA ITALIA - OLD SUMMER PROMOTION
Special Catering & Delivery
Direct Catering Hotline: (312) 555-9988
Location: 1428 N Milwaukee Ave, Chicago, IL 60622
Delivery Timings: 12:00 PM - 09:00 PM Daily
FLYER;

file_put_contents(__DIR__ . '/old_summer_flyer.txt', $conflictingFlyer);

// Also create a sample image for the gallery!
$img = imagecreatetruecolor(600, 400);
$bg = imagecolorallocate($img, 217, 119, 6); // amber
$white = imagecolorallocate($img, 255, 255, 255);
imagefilledrectangle($img, 0, 0, 600, 400, $bg);
imagestring($img, 5, 160, 180, "Trattoria Bella Italia - Fresh Pasta", $white);
imagestring($img, 3, 210, 210, "Chef Special Handmade Tagliatelle", $white);
imagejpeg($img, __DIR__ . '/handmade_pasta.jpg', 90);
imagedestroy($img);

echo "Samples updated successfully.\n";
