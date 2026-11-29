<?php

$text = "TRATTORIA BELLA ITALIA - DINNER MENU\n1428 N Milwaukee Ave, Chicago, IL 60622\nPhone: (312) 555-0199\nHours: Mon-Sun 11:30 AM - 10:00 PM\nEmail: contact@bellachicago.com\n\nANTIPASTI\nBruschetta Classica - $12.00\nGrilled artisan bread, heirloom tomatoes, fresh basil, garlic, aged balsamic.\n\nCalamari Fritti - $16.50\nWild-caught crispy squid, lemon herb aioli, spicy marinara.\n\nPRIMI PIATTI\nHandmade Tagliatelle Bolognese - $24.00\nSlow-braised beef and pork ragu, San Marzano tomatoes, Parmigiano-Reggiano.\n\nRavioli di Zucca - $22.00\nRoasted butternut squash ravioli, brown butter sage sauce, crushed amaretti.\n\nSECONDI\nPollo al Limone - $26.00\nPan-seared organic chicken breast, capers, white wine lemon butter, roasted fingerling potatoes.\n\nDOLCI\nClassic Tiramisu - $11.00\nEspresso-soaked ladyfingers, mascarpone cream, cocoa powder.";

// Minimal valid PDF 1.4 stream
$lines = explode("\n", $text);
$stream = "BT /F1 10 Tf 50 750 Td 14 TL ";
foreach ($lines as $line) {
    $cleanLine = str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $line);
    $stream .= "(" . $cleanLine . ") ' ";
}
$stream .= "ET";
$len = strlen($stream);

$pdf = "%PDF-1.4\n";
$pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
$pdf .= "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
$pdf .= "3 0 obj\n<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 4 0 R >> >> /MediaBox [0 0 612 792] /Contents 5 0 R >>\nendobj\n";
$pdf .= "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
$pdf .= "5 0 obj\n<< /Length " . $len . " >>\nstream\n" . $stream . "\nendstream\nendobj\n";
$offset5 = strlen($pdf) - strlen("5 0 obj\n<< /Length " . $len . " >>\nstream\n" . $stream . "\nendstream\nendobj\n");

$xrefOffset = strlen($pdf);
$pdf .= "xref\n0 6\n0000000000 65535 f \n";
$pdf .= sprintf("%010d 00000 n \n", 9);
$pdf .= sprintf("%010d 00000 n \n", 58);
$pdf .= sprintf("%010d 00000 n \n", 115);
$pdf .= sprintf("%010d 00000 n \n", 244);
$pdf .= sprintf("%010d 00000 n \n", 318);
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

echo "Samples created:\n";
echo "- samples/trattoria_bella_menu.pdf\n";
echo "- samples/old_summer_flyer.txt\n";
echo "- samples/handmade_pasta.jpg\n";
