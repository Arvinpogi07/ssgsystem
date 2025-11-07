<?php
// Load local env (OPENAI_API_KEY) if available
@require_once __DIR__ . '/../includes/env.php';
// Enhanced Chatbot API with better context and capabilities
// Tries OpenAI if OPENAI_API_KEY is set in environment; otherwise falls back to improved keyword answers.

header('Content-Type: application/json');

// CORS for local use (optional)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    exit();
}
header('Access-Control-Allow-Origin: *');

$message = isset($_POST['message']) ? trim($_POST['message']) : '';
if ($message === '') {
    echo json_encode(['success' => false, 'error' => 'Empty message', 'answer' => '']);
    exit();
}

$apiKey = getenv('OPENAI_API_KEY');

function call_openai($apiKey, $message) {
    // Enhanced system prompt with more context about the SSG system
    $payload = [
        'model' => 'gpt-4o-mini',
        'messages' => [
            ['role' => 'system', 'content' => 'You are an expert assistant for the OMSC SSG digital governance platform. This system manages student governance communication, document approvals, announcements, student feedback, and chat support. The platform has roles: Federation Admin, SAS Coordinator, Campus Director, Adviser, Co-Adviser, SSG Officers, and Students. Key features include: Document Management System, Announcement System, Feedback System, Real-time Chat System, AI Suggestions Tool, and Activity Logs. Be concise, helpful, and accurate. If you don\'t know something, suggest checking with system administrators.'],
            ['role' => 'user', 'content' => $message]
        ],
        'temperature' => 0.3,
        'max_tokens' => 800
    ];
    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    // Improve reliability on Windows dev environments with missing CA bundle
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($resp === false || $http >= 400) {
        return null;
    }
    $data = json_decode($resp, true);
    $answer = $data['choices'][0]['message']['content'] ?? '';
    return $answer ?: null;
}

function fallback_answer($q) {
    $qLower = mb_strtolower($q);
    $map = [
        // Enhanced responses with more detailed information
        'upload' => "To upload a document: Login as SSG Officer → Go to 'Submit Documents' → Fill in title and description → Choose your PDF/DOC/DOCX file → Click Submit. Supported formats: PDF, DOC, DOCX.",
        'submit' => "Document submission process: SSG Officers can submit documents by going to the 'Submit Documents' section, filling in the required information, and uploading their file. The document will then go through the review process.",
        'status' => "To check document status: Login as SSG Officer → Go to 'My Documents' → View the status column. Statuses include: Pending (waiting review), Returned (needs corrections), Approved (complete).",
        'screenshot' => "Reviewers can attach screenshots when reviewing documents. To view: Go to 'My Documents' → Click on a document → View Comments to see any annotated images or screenshots provided by reviewers.",
        'review' => "Document review process: Reviewers (SAS Coordinator, Campus Director, Advisers) use the 'Review Inbox' to approve or return documents. They can add comments and even attach screenshots for clarity.",
        'login' => "To login: Visit /ssgsystem/login.php → Enter your username and password → Select your role from the dropdown → Click Login. Each role has different permissions and dashboards.",
        'logout' => "To logout: Click the 'Logout' button in the top-right corner of any page. This will end your session securely.",
        'dashboard' => "Each role has a customized dashboard: Admin sees system overview and user management; SAS/Campus Director/Advisers see document review stats; SSG Officers see submission stats; Students see announcements and can submit feedback.",
        'announcement' => "Announcements can be posted by Admin and SSG Officers: Go to 'Announcements' section → Click 'Post New Announcement' → Fill in title and content → Submit. Students can view announcements on their dashboard.",
        'error' => "For troubleshooting: Copy the exact error message you're seeing and contact system administrators. Common issues include file size limits (max 10MB) and unsupported file formats.",
        'hello' => "Hello! I'm your SSG system assistant. I can help you with document submissions, checking statuses, announcements, feedback, and more. What do you need help with?",
        'hi' => "Hi there! I'm here to assist with your SSG platform needs. Whether it's submitting documents, checking statuses, or navigating the system, just ask!",
        'kumusta' => "Kumusta! Mabuti ba? Ako po ang assistant mo para sa SSG system. Puwede kitang tulungan sa pag-upload ng dokumento, pag-check ng status, o kahit anong tanong tungkol sa system.",
        'how are you' => "I'm functioning well and ready to help you with your SSG tasks! I can assist with document submissions, status checks, announcements, feedback, and navigating the system.",
        'help' => "I can help with many SSG tasks! Common requests include: uploading documents, checking document status, posting announcements, submitting feedback, using the chat system, and getting AI suggestions for documents. What specifically do you need?",
        'chat' => "The chat system allows real-time communication: Students can chat with staff members (Admin, SAS, Campus Director, Advisers, SSG Officers). To use: Go to 'Chat Support' in your menu → Select a contact → Type your message. Staff can see chats from multiple students.",
        'feedback' => "Students can submit feedback: Go to 'Submit Feedback' → Enter subject and detailed message → Submit. Feedback status tracking shows: Open (new), In Progress (being addressed), Resolved (completed). Staff can respond to feedback.",
        'ai' => "AI Document Analysis helps improve documents: SSG Officers can paste document text into the 'AI Document Analysis' tool to get suggestions for grammar, formatting, and clarity improvements. It also provides document statistics like word count.",
        'document' => "Document management features: SSG Officers submit documents (PDF/DOC/DOCX) for review. Reviewers (SAS, Campus Director, Advisers) can approve or return with comments. Document status tracking shows progress through the workflow.",
        'report' => "Activity logs track user actions: Admins can view the 'System Logs' to see a comprehensive audit trail of user activities including logins, document submissions, announcements posted, and feedback submitted.",
        'role' => "The system has 7 roles with different permissions: 1) Federation Admin (full access), 2) SAS Coordinator (document review), 3) Campus Director (document review), 4) Adviser/Co-Adviser (document review), 5) SSG Officers (document submission), 6) Students (announcements, feedback, chat)."
    ];
    foreach ($map as $k => $v) {
        if (strpos($qLower, $k) !== false) return $v;
    }
    return "I can help with your SSG tasks including document submissions, status checks, announcements, feedback, chat support, and AI document analysis. Please describe what you need in a short sentence. For technical issues, please provide the exact error message.";
}

$answer = null;
if (!empty($apiKey)) {
    $answer = call_openai($apiKey, $message);
}
if ($answer === null) {
    $answer = fallback_answer($message);
}

echo json_encode(['success' => true, 'answer' => $answer]);
exit();
?>