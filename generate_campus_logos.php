<?php
// Script to generate placeholder logos for campuses
// In a real implementation, these would be replaced with actual logos

function createCampusLogo($campusName, $icon) {
    // Create image directory if it doesn't exist
    if (!is_dir('assets/img/campuses')) {
        mkdir('assets/img/campuses', 0777, true);
    }
    
    // For now, we'll just create a text file indicating what the logo should be
    $filename = 'assets/img/campuses/' . strtolower(str_replace(' ', '_', $campusName)) . '.txt';
    $content = "Placeholder for $campusName logo\nIcon: $icon\n\nIn a real implementation, this would be a logo image file.";
    file_put_contents($filename, $content);
    
    return $filename;
}

// Create logos for each campus
$campuses = [
    ['Mamburao Campus', 'fas fa-landmark'],
    ['Sablayan Campus', 'fas fa-mountain'],
    ['San Jose Campus', 'fas fa-church'],
    ['Murtha Campus', 'fas fa-water'],
    ['Labangan Campus', 'fas fa-seedling'],
    ['Lubang Campus', 'fas fa-ship']
];

echo "<h1>Generating Campus Logos</h1>\n";
echo "<p>Creating placeholder logos for all campuses:</p>\n";
echo "<ul>\n";

foreach ($campuses as $campus) {
    $filename = createCampusLogo($campus[0], $campus[1]);
    echo "<li>Created: $filename</li>\n";
}

echo "</ul>\n";
echo "<p>Logos generated successfully! In a real implementation, these would be replaced with actual logo images.</p>\n";
echo "<a href='landing.php'>View Landing Page</a>\n";
?>