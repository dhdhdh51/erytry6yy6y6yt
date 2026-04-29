-- ============================================================
--  ExamPortal — database.sql
--  Import this file in phpMyAdmin before first run
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---- admins ------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- users -------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NOT NULL UNIQUE,
  `phone`      VARCHAR(20)  NOT NULL DEFAULT '',
  `password`   VARCHAR(255) NOT NULL,
  `is_active`  TINYINT(1) DEFAULT 1,
  `is_paid`    TINYINT(1) DEFAULT 0,
  `is_free`    TINYINT(1) DEFAULT 0,
  `paid_at`    DATETIME    DEFAULT NULL,
  `created_at` DATETIME    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- password_resets ---------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email`      VARCHAR(150) NOT NULL,
  `token`      VARCHAR(128) NOT NULL UNIQUE,
  `expires_at` DATETIME NOT NULL,
  `used`       TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_token` (`token`),
  INDEX `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- payments ----------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`      INT UNSIGNED NOT NULL,
  `txnid`        VARCHAR(100) NOT NULL,
  `payu_txnid`   VARCHAR(100) DEFAULT '',
  `amount`       DECIMAL(10,2) NOT NULL,
  `status`       ENUM('pending','success','failed') DEFAULT 'pending',
  `mode`         VARCHAR(50) DEFAULT '',
  `bank_ref`     VARCHAR(100) DEFAULT '',
  `error_msg`    TEXT,
  `raw_response` TEXT,
  `created_at`   DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_user` (`user_id`),
  INDEX `idx_txnid` (`txnid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- site_settings -----------------------------------------
CREATE TABLE IF NOT EXISTS `site_settings` (
  `skey`       VARCHAR(100) NOT NULL PRIMARY KEY,
  `sval`       TEXT,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- categories --------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`           VARCHAR(150) NOT NULL,
  `name_en`        VARCHAR(150) NOT NULL DEFAULT '',
  `slug`           VARCHAR(150) NOT NULL UNIQUE,
  `description`    TEXT,
  `description_en` TEXT,
  `icon`           VARCHAR(50) DEFAULT 'bi-journal-text',
  `color`          VARCHAR(20) DEFAULT '#c0392b',
  `is_active`      TINYINT(1) DEFAULT 1,
  `created_at`     DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- exams -------------------------------------------------
CREATE TABLE IF NOT EXISTS `exams` (
  `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id`      INT UNSIGNED NOT NULL,
  `title`            VARCHAR(200) NOT NULL,
  `title_en`         VARCHAR(200) NOT NULL DEFAULT '',
  `slug`             VARCHAR(200) NOT NULL UNIQUE,
  `description`      TEXT,
  `description_en`   TEXT,
  `duration_minutes` INT UNSIGNED DEFAULT 60,
  `total_marks`      INT UNSIGNED DEFAULT 100,
  `pass_marks`       INT UNSIGNED DEFAULT 40,
  `is_active`        TINYINT(1) DEFAULT 1,
  `is_free`          TINYINT(1) DEFAULT 0,
  `show_explanation` TINYINT(1) DEFAULT 1,
  `meta_title`       VARCHAR(200) DEFAULT '',
  `meta_desc`        VARCHAR(300) DEFAULT '',
  `meta_keywords`    VARCHAR(300) DEFAULT '',
  `created_at`       DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_cat` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- questions ---------------------------------------------
CREATE TABLE IF NOT EXISTS `questions` (
  `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `exam_id`          INT UNSIGNED NOT NULL,
  `question_text`    TEXT NOT NULL,
  `question_text_en` TEXT,
  `option_a`         VARCHAR(500) NOT NULL,
  `option_b`         VARCHAR(500) NOT NULL,
  `option_c`         VARCHAR(500) NOT NULL,
  `option_d`         VARCHAR(500) NOT NULL,
  `option_a_en`      VARCHAR(500) DEFAULT '',
  `option_b_en`      VARCHAR(500) DEFAULT '',
  `option_c_en`      VARCHAR(500) DEFAULT '',
  `option_d_en`      VARCHAR(500) DEFAULT '',
  `correct_option`   ENUM('A','B','C','D') NOT NULL,
  `explanation`      TEXT,
  `explanation_en`   TEXT,
  `marks`            INT DEFAULT 1,
  `sort_order`       INT DEFAULT 0,
  `created_at`       DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_exam` (`exam_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- attempts ----------------------------------------------
CREATE TABLE IF NOT EXISTS `attempts` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`         INT UNSIGNED NOT NULL,
  `exam_id`         INT UNSIGNED NOT NULL,
  `score`           DECIMAL(8,2) DEFAULT 0,
  `total_questions` INT DEFAULT 0,
  `correct_answers` INT DEFAULT 0,
  `wrong_answers`   INT DEFAULT 0,
  `skipped`         INT DEFAULT 0,
  `time_taken`      INT DEFAULT 0,
  `status`          ENUM('in_progress','completed') DEFAULT 'in_progress',
  `started_at`      DATETIME DEFAULT CURRENT_TIMESTAMP,
  `completed_at`    DATETIME DEFAULT NULL,
  INDEX `idx_user` (`user_id`),
  INDEX `idx_exam` (`exam_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- attempt_answers ---------------------------------------
CREATE TABLE IF NOT EXISTS `attempt_answers` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `attempt_id`      INT UNSIGNED NOT NULL,
  `question_id`     INT UNSIGNED NOT NULL,
  `selected_option` ENUM('A','B','C','D','') DEFAULT '',
  `is_correct`      TINYINT(1) DEFAULT 0,
  INDEX `idx_attempt` (`attempt_id`),
  INDEX `idx_question` (`question_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin: email=admin@examportal.com  password=admin123
INSERT INTO `admins` (`name`,`email`,`password`) VALUES
('Super Admin','admin@examportal.com','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Categories
INSERT INTO `categories` (`name`,`name_en`,`slug`,`description`,`description_en`,`icon`,`color`) VALUES
('यूपी पुलिस','UP Police','up-police','उत्तर प्रदेश पुलिस भर्ती परीक्षा अभ्यास','Practice for UP Police Recruitment Exam','bi-shield-fill','#c0392b'),
('यूपी होम गार्ड','UP Home Guard','up-home-guard','यूपी होम गार्ड भर्ती परीक्षा अभ्यास','Practice for UP Home Guard Recruitment','bi-house-fill','#1e3a5f'),
('यूपी टीईटी','UP TET','up-tet','उत्तर प्रदेश शिक्षक पात्रता परीक्षा','Uttar Pradesh Teacher Eligibility Test','bi-pencil-fill','#27ae60'),
('एसएससी जीडी','SSC GD','ssc-gd','एसएससी जनरल ड्यूटी परीक्षा अभ्यास','SSC General Duty Exam Practice','bi-star-fill','#f59e0b'),
('रेलवे','Railway','railway','रेलवे भर्ती बोर्ड परीक्षा अभ्यास','Railway Recruitment Board Exam Practice','bi-train-front-fill','#8e44ad');

-- Exams
INSERT INTO `exams` (`category_id`,`title`,`title_en`,`slug`,`description`,`description_en`,`duration_minutes`,`total_marks`,`pass_marks`,`is_active`,`is_free`,`show_explanation`) VALUES
(1,'यूपी पुलिस फ्री डेमो टेस्ट','UP Police Free Demo Test','up-police-free-demo','यूपी पुलिस भर्ती परीक्षा का निःशुल्क डेमो टेस्ट - 10 प्रश्न','Free demo test for UP Police recruitment - 10 questions',15,10,4,1,1,1),
(1,'यूपी पुलिस पूर्ण टेस्ट 2024','UP Police Full Test 2024','up-police-full-2024','यूपी पुलिस भर्ती परीक्षा का पूर्ण अभ्यास टेस्ट - 100 प्रश्न','Full practice test for UP Police 2024 - 100 questions',90,100,40,1,0,1);

-- 10 Sample Questions for exam_id=1
INSERT INTO `questions` (`exam_id`,`question_text`,`question_text_en`,`option_a`,`option_b`,`option_c`,`option_d`,`option_a_en`,`option_b_en`,`option_c_en`,`option_d_en`,`correct_option`,`explanation`,`explanation_en`,`marks`,`sort_order`) VALUES
(1,'भारत का राष्ट्रीय पशु कौन सा है?','What is the national animal of India?','शेर','बाघ','हाथी','गाय','Lion','Tiger','Elephant','Cow','B','बाघ (Royal Bengal Tiger) भारत का राष्ट्रीय पशु है। इसे 1973 में राष्ट्रीय पशु घोषित किया गया था।','Tiger (Royal Bengal Tiger) is the national animal of India. It was declared national animal in 1973.',1,1),
(1,'उत्तर प्रदेश की राजधानी क्या है?','What is the capital of Uttar Pradesh?','आगरा','वाराणसी','लखनऊ','कानपुर','Agra','Varanasi','Lucknow','Kanpur','C','लखनऊ उत्तर प्रदेश की राजधानी है। इसे नवाबों का शहर भी कहते हैं।','Lucknow is the capital of Uttar Pradesh. It is also known as the City of Nawabs.',1,2),
(1,'भारत में कितने राज्य हैं?','How many states are there in India?','28','29','30','31','28','29','30','31','A','वर्तमान में भारत में 28 राज्य और 8 केंद्र शासित प्रदेश हैं।','Currently India has 28 states and 8 Union Territories.',1,3),
(1,'भारतीय संविधान कब लागू हुआ?','When was the Indian Constitution implemented?','15 अगस्त 1947','26 जनवरी 1950','2 अक्टूबर 1952','1 नवम्बर 1956','15 Aug 1947','26 Jan 1950','2 Oct 1952','1 Nov 1956','B','भारतीय संविधान 26 जनवरी 1950 को लागू हुआ। इसीलिए हम 26 जनवरी को गणतंत्र दिवस मनाते हैं।','Indian Constitution came into force on 26 January 1950. That is why we celebrate 26 January as Republic Day.',1,4),
(1,'यूपी पुलिस का हेड क्वार्टर कहाँ है?','Where is the UP Police Headquarters?','आगरा','लखनऊ','प्रयागराज','मेरठ','Agra','Lucknow','Prayagraj','Meerut','B','उत्तर प्रदेश पुलिस का मुख्यालय लखनऊ में है।','The headquarters of Uttar Pradesh Police is in Lucknow.',1,5),
(1,'भारत का सबसे बड़ा राज्य कौन सा है?','Which is the largest state of India by area?','महाराष्ट्र','मध्य प्रदेश','उत्तर प्रदेश','राजस्थान','Maharashtra','Madhya Pradesh','Uttar Pradesh','Rajasthan','D','क्षेत्रफल की दृष्टि से राजस्थान भारत का सबसे बड़ा राज्य है।','Rajasthan is the largest state of India by area.',1,6),
(1,'भारत का राष्ट्रगान किसने लिखा?','Who wrote the National Anthem of India?','महात्मा गाँधी','रवींद्रनाथ टैगोर','सुभाष चंद्र बोस','जवाहरलाल नेहरू','Mahatma Gandhi','Rabindranath Tagore','Subhash Chandra Bose','Jawaharlal Nehru','B','भारत का राष्ट्रगान "जन गण मन" रवींद्रनाथ टैगोर ने लिखा था।','The National Anthem of India "Jana Gana Mana" was written by Rabindranath Tagore.',1,7),
(1,'भारत का राष्ट्रीय खेल क्या है?','What is the national sport of India?','क्रिकेट','हॉकी','कबड्डी','बैडमिंटन','Cricket','Hockey','Kabaddi','Badminton','B','हॉकी भारत का राष्ट्रीय खेल है। भारतीय हॉकी टीम ने ओलंपिक में कई स्वर्ण पदक जीते हैं।','Hockey is the national sport of India. The Indian hockey team has won several Olympic gold medals.',1,8),
(1,'भारत की सबसे लंबी नदी कौन सी है?','Which is the longest river of India?','यमुना','गंगा','ब्रह्मपुत्र','गोदावरी','Yamuna','Ganga','Brahmaputra','Godavari','B','गंगा नदी भारत की सबसे लंबी नदी है। इसकी लंबाई लगभग 2525 किलोमीटर है।','Ganga is the longest river of India. Its length is approximately 2525 kilometers.',1,9),
(1,'हिंदी किस लिपि में लिखी जाती है?','In which script is Hindi written?','गुरुमुखी','देवनागरी','रोमन','अरबी','Gurmukhi','Devanagari','Roman','Arabic','B','हिंदी देवनागरी लिपि में लिखी जाती है। देवनागरी लिपि भारत की सबसे प्रमुख लिपि है।','Hindi is written in Devanagari script. Devanagari is the most prominent script of India.',1,10);

-- Default site settings
INSERT INTO `site_settings` (`skey`,`sval`) VALUES
('site_name','ExamPortal'),
('site_tagline','India\'s #1 Competition Exam Practice Platform'),
('site_desc','ExamPortal is a comprehensive mock test platform for UP Police, UP TET, SSC GD, Railway and other competitive examinations.'),
('smtp_host','smtp.gmail.com'),
('smtp_port','587'),
('smtp_secure','tls'),
('smtp_user','your@gmail.com'),
('smtp_pass','your_app_password'),
('smtp_from_name','ExamPortal'),
('smtp_from_email','your@gmail.com'),
('payu_key','your_payu_key'),
('payu_salt','your_payu_salt'),
('payu_mode','test'),
('payu_amount','9'),
('seo_home_title','ExamPortal – Mock Tests for UP Police, SSC GD, Railway'),
('seo_home_desc','Practice free and paid mock tests for UP Police, UP TET, SSC GD, Railway and other competitive exams in Hindi and English.'),
('seo_home_kw','UP Police mock test, SSC GD practice, Railway exam, competition exam, UP TET'),
('seo_exams_title','Browse Mock Tests – ExamPortal'),
('seo_exams_desc','Browse all available mock tests for competitive exams.'),
('seo_login_title','Login – ExamPortal'),
('seo_register_title','Register – ExamPortal'),
('seo_dashboard_title','Dashboard – ExamPortal');
