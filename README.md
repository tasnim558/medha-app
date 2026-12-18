# মেধা (MEDHA) — এআই চালিত শিক্ষা প্ল্যাটফর্ম
**ট্যাগলাইন:** Learn Smarter. Grow Better.

**মেধা (MEDHA)** একটি আধুনিক, হালকা ও সম্পূর্ণ কার্যকরী PHP 8+ এবং MySQL ভিত্তিক এডুকেশন প্ল্যাটফর্ম, যেখানে শুধুমাত্র **Student** এবং **Teacher** রোল রয়েছে এবং Google Gemini AI ইন্টিগ্রেশন যুক্ত করা হয়েছে।

---

## ১. XAMPP সেটআপ (লোকাল সার্ভার)
১. আপনার কম্পিউটারে **XAMPP** ইনস্টল এবং চালু করুন (**Apache** এবং **MySQL** Start করুন)।
২. প্রজেক্ট ফোল্ডারটি `C:\xampp\htdocs\study` লোকেশনে রাখুন।
৩. ব্রাউজারে `http://localhost/study` ভিজিট করুন।

---

## ২. ডাটাবেজ ইমপোর্ট (`medha`)
১. ব্রাউজারে `http://localhost/phpmyadmin` ওপেন করুন।
২. বাম পাশ থেকে **New** ক্লিক করে `medha` নামে একটি ডাটাবেজ তৈরি করুন (অথবা সরাসরি Import করুন)।
৩. **Import** ট্যাবে গিয়ে প্রজেক্টের `database/medha.sql` ফাইলটি সিলেক্ট করে **Go / Import** বাটনে ক্লিক করুন।

---

## ৩. Google Gemini API কনফিগারেশন
১. [Google AI Studio](https://aistudio.google.com/) থেকে একটি ফ্রি **Gemini API Key** সংগ্রহ করুন।
২. `config/secrets.php` নামে একটি নতুন ফাইল তৈরি করুন এবং নিচের কোডটি দিন:
```php
<?php
define('GEMINI_API_KEY', 'আপনার_GEMINI_API_KEY_এখানে_দিন');
```
*(নিরাপত্তার জন্য API Key কখনোই ফ্রন্টএন্ড JavaScript-এ রাখা হয়নি।)*

---

## ৪. InfinityFree হোস্টিং গাইডলাইন
১. InfinityFree-তে একটি ফ্রি অ্যাকাউন্ট ও MySQL ডাটাবেজ তৈরি করুন।
২. `database/medha.sql` ফাইলটি InfinityFree-এর phpMyAdmin-এ ইমপোর্ট করুন।
৩. প্রজেক্টের সব ফাইল `htdocs` ফোল্ডারে আপলোড করুন।
৪. `config/secrets.php` ফাইলে InfinityFree-এর `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` এবং `GEMINI_API_KEY` সেট করুন:
```php
<?php
define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_NAME', 'if0_XXXX_medha');
define('DB_USER', 'if0_XXXX');
define('DB_PASS', 'আপনার_ডাটাবেজ_পাসওয়ার্ড');
define('GEMINI_API_KEY', 'আপনার_GEMINI_API_KEY');
```

---

## ৫. মূল ফিচারসমূহ
- **Student Panel:** ড্যাশবোর্ড, স্টাডি টাইমলাইন, স্টাডি রুটিন, AI স্টাডি প্ল্যানার, লার্নিং ইভ্যালুয়েশন, ক্লাসরুম, ডিজিটাল লাইব্রেরি (PDF রিডার + AI টিউটর), গ্লোবাল AI অ্যাসিস্ট্যান্ট, নোটস, নোটিফিকেশন, সেটিংস (Light/Dark মোড, বাংলা/English, Sound ON/OFF)।
- **Teacher Panel:** ড্যাশবোর্ড, টিচার প্রোফাইল, ক্লাসরুম ও জয়েন কোড, নোটিশ ও ঘোষণা, অনলাইন ক্লাস (Zoom/Google Meet লিংক), ডিজিটাল লাইব্রেরি আপলোড (কভার ইমেজ + PDF), AI প্রশ্নপত্র ও লেসন প্ল্যান জেনারেটর, স্টুডেন্ট প্রোগ্রেস।
