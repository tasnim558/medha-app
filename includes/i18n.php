<?php
/**
 * MEDHA — Bilingual Support (English & Bengali)
 */

function current_lang(): string {
    if (!empty($_GET['lang']) && in_array($_GET['lang'], ['en', 'bn'], true)) {
        $_SESSION['lang'] = $_GET['lang'];
    }
    return $_SESSION['lang'] ?? 'en';
}

function t(string $key): string {
    static $translations = [
        'en' => [
            'app_name' => 'MEDHA',
            'tagline' => 'Learn Smarter. Grow Better.',
            'login' => 'Login',
            'register' => 'Register',
            'logout' => 'Logout',
            'dashboard' => 'Dashboard',
            'study_timeline' => 'Study Timeline',
            'study_routine' => 'Study Routine',
            'ai_planner' => 'AI Study Planner',
            'learning_eval' => 'Learning Evaluation',
            'my_classroom' => 'My Classroom',
            'my_classrooms' => 'My Classrooms',
            'find_teacher' => 'Find a Teacher',
            'tuition_posts' => 'Tuition Posts',
            'digital_library' => 'Digital Library',
            'ai_assistant' => 'Global AI Assistant',
            'my_notes' => 'My Notes',
            'notifications' => 'Notifications',
            'settings' => 'Settings',
            'teacher_profile' => 'Teacher Profile',
            'announcements' => 'Notice & Announcements',
            'online_classes' => 'Online Class Scheduling',
            'library_upload' => 'Digital Library Upload',
            'ai_question_paper' => 'AI Question Paper Generator',
            'ai_lesson_plan' => 'AI Lesson Plan Generator',
            'student_progress' => 'Student Progress',
            'welcome_back' => 'Welcome back',
            'student' => 'Student',
            'teacher' => 'Teacher',
            'save' => 'Save',
            'cancel' => 'Cancel',
            'delete' => 'Delete',
            'edit' => 'Edit',
            'search' => 'Search',
            'read_pdf' => 'Read PDF',
        ],
        'bn' => [
            'app_name' => 'মেধা (MEDHA)',
            'tagline' => 'স্মার্টভাবে শিখুন, আরও এগিয়ে যান।',
            'login' => 'লগইন',
            'register' => 'নিবন্ধন',
            'logout' => 'লগআউট',
            'dashboard' => 'ড্যাশবোর্ড',
            'study_timeline' => 'স্টাডি টাইমলাইন',
            'study_routine' => 'স্টাডি রুটিন',
            'ai_planner' => 'এআই স্টাডি প্ল্যানার',
            'learning_eval' => 'লার্নিং ইভ্যালুয়েশন',
            'my_classroom' => 'আমার ক্লাসরুম',
            'my_classrooms' => 'আমার ক্লাসরুমসমূহ',
            'find_teacher' => 'শিক্ষক খুঁজুন (টিউশন)',
            'tuition_posts' => 'টিউশন পোস্ট',
            'digital_library' => 'ডিজিটাল লাইব্রেরি',
            'ai_assistant' => 'গ্লোবাল এআই অ্যাসিস্ট্যান্ট',
            'my_notes' => 'আমার নোটস',
            'notifications' => 'নোটিফিকেশন',
            'settings' => 'সেটিংস',
            'teacher_profile' => 'শিক্ষক প্রোফাইল',
            'announcements' => 'নোটিশ ও ঘোষণা',
            'online_classes' => 'অনলাইন ক্লাস শিডিউল',
            'library_upload' => 'ডিজিটাল লাইব্রেরি আপলোড',
            'ai_question_paper' => 'এআই প্রশ্নপত্র জেনারেটর',
            'ai_lesson_plan' => 'এআই লেসন প্ল্যান জেনারেটর',
            'student_progress' => 'শিক্ষার্থীদের অগ্রগতি',
            'welcome_back' => 'স্বাগতম',
            'student' => 'শিক্ষার্থী',
            'teacher' => 'শিক্ষক',
            'save' => 'সংরক্ষণ করুন',
            'cancel' => 'বাতিল',
            'delete' => 'মুছে ফেলুন',
            'edit' => 'সম্পাদনা',
            'search' => 'অনুসন্ধান',
            'read_pdf' => 'PDF পড়ুন',
        ],
    ];

    $lang = current_lang();
    return $translations[$lang][$key] ?? $translations['en'][$key] ?? $key;
}
