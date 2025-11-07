<?php
// Script to create simple campus logo images

function createCampusLogoImage($campusName, $filename) {
    // Create a simple image with text
    $width = 200;
    $height = 200;
    
    // Create image
    $image = imagecreate($width, $height);
    
    // Colors
    $background = imagecolorallocate($image, 255, 255, 255); // White
    $textColor = imagecolorallocate($image, 106, 17, 203); // Purple
    
    // Add text
    $font = 5; // Built-in font
    $text = substr($campusName, 0, 3); // First 3 letters
    $textWidth = imagefontwidth($font) * strlen($text);
    $textHeight = imagefontheight($font);
    $x = ($width - $textWidth) / 2;
    $y = ($height - $textHeight) / 2;
    
    imagestring($image, $font, $x, $y, $text, $textColor);
    
    // Save image
    imagepng($image, $filename);
    imagedestroy($image);
    
    return $filename;
}

// Create logos for each campus
$campuses = [
    ['Mamburao Campus', 'assets/img/campuses/mamburao_campus.png'],
    ['Sablayan Campus', 'assets/img/campuses/sablayan_campus.png'],
    ['San Jose Campus', 'assets/img/campuses/san_jose_campus.png'],
    ['Murtha Campus', 'assets/img/campuses/murtha_campus.png'],
    ['Labangan Campus', 'assets/img/campuses/labangan_campus.png'],
    ['Lubang Campus', 'assets/img/campuses/lubang_campus.png']
];

echo "<h1>Creating Campus Logo Images</h1>\n";
echo "<p>Generating logo images for all campuses:</p>\n";
echo "<ul>\n";

foreach ($campuses as $campus) {
    $filename = createCampusLogoImage($campus[0], $campus[1]);
    echo "<li>Created: $filename</li>\n";
}

echo "</ul>\n";
echo "<p>Logo images created successfully!</p>\n";
echo "<a href='landing.php'>View Landing Page</a>\n";

// Check if GD library is available
if (!extension_loaded('gd')) {
    echo "<p style='color: red;'><strong>Warning:</strong> GD library is not available. Logo images were not created.</p>\n";
    echo "<p>In a real implementation, you would need to:</p>\n";
    echo "<ol>\n";
    echo "<li>Enable GD library in your PHP configuration</li>\n";
    echo "<li>Or manually add logo images to the assets/img/campuses/ directory</li>\n";
    echo "</ol>\n";
}
?>