<?php
require_once 'includes/db_connect.php';

// Insert test messages between student and campus_director
// Get user IDs
$student_result = $conn->query("SELECT id FROM users WHERE username = 'student' LIMIT 1");
$director_result = $conn->query("SELECT id FROM users WHERE username = 'campus_director' LIMIT 1");

if ($student_result && $director_result) {
    $student = $student_result->fetch_assoc();
    $director = $director_result->fetch_assoc();
    
    if ($student && $director) {
        $student_id = $student['id'];
        $director_id = $director['id'];
        
        // Insert test messages
        $messages = [
            "Hello, I have a question about the upcoming event.",
            "Can you provide more details about the student leadership conference?",
            "Sure! The conference will be held on November 15th at the main auditorium.",
            "What topics will be covered in the conference?",
            "We'll have sessions on leadership skills, team building, and campus governance."
        ];
        
        foreach ($messages as $i => $message) {
            // Alternate between student and director
            $sender_id = ($i % 2 == 0) ? $student_id : $director_id;
            $receiver_id = ($i % 2 == 0) ? $director_id : $student_id;
            
            $stmt = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $sender_id, $receiver_id, $message);
            
            if ($stmt->execute()) {
                echo "Message inserted successfully\n";
            } else {
                echo "Error inserting message: " . $conn->error . "\n";
            }
        }
        
        echo "Test messages inserted successfully!\n";
    } else {
        echo "Could not find student or director user\n";
    }
} else {
    echo "Error querying users: " . $conn->error . "\n";
}

$conn->close();
?>