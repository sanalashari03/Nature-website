/*
SQLyog Ultimate v12.5.0 (64 bit)
MySQL - 10.4.32-MariaDB : Database - online_blogging_application
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`online_blogging_application` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `online_blogging_application`;

/*Table structure for table `blog` */

DROP TABLE IF EXISTS `blog`;

CREATE TABLE `blog` (
  `blog_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `blog_title` varchar(200) DEFAULT NULL,
  `post_per_page` int(11) DEFAULT NULL,
  `blog_background_image` text DEFAULT NULL,
  `blog_status` enum('Active','InActive') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`blog_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `blog_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `blog` */

insert  into `blog`(`blog_id`,`user_id`,`blog_title`,`post_per_page`,`blog_background_image`,`blog_status`,`created_at`,`updated_at`) values 
(9,47,'flower white',10,'68b9b5e837aca.jpg','Active','2025-09-04 20:53:12',NULL),
(10,57,'yellow flower',10,'68b9b5fdb22c8.jpg','Active','2025-09-04 20:53:33',NULL);

/*Table structure for table `category` */

DROP TABLE IF EXISTS `category`;

CREATE TABLE `category` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_title` varchar(100) DEFAULT NULL,
  `category_description` text DEFAULT NULL,
  `category_status` enum('Active','InActive') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `category` */

insert  into `category`(`category_id`,`category_title`,`category_description`,`category_status`,`created_at`,`updated_at`) values 
(1,'Computer','information_technology','Active','2025-09-10 16:18:43','2025-09-10 16:18:43'),
(2,'travel','dubai is good lifstyle','Active','2025-05-24 00:36:58',NULL);

/*Table structure for table `following_blog` */

DROP TABLE IF EXISTS `following_blog`;

CREATE TABLE `following_blog` (
  `follow_id` int(11) NOT NULL AUTO_INCREMENT,
  `follower_id` int(11) DEFAULT NULL,
  `blog_following_id` int(11) DEFAULT NULL,
  `status` enum('Followed','Unfollowed') DEFAULT 'Followed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`follow_id`),
  KEY `blog_following_id` (`blog_following_id`),
  KEY `follower_id` (`follower_id`),
  CONSTRAINT `following_blog_ibfk_1` FOREIGN KEY (`blog_following_id`) REFERENCES `blog` (`blog_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `following_blog_ibfk_2` FOREIGN KEY (`follower_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `following_blog` */

/*Table structure for table `footer_settings` */

DROP TABLE IF EXISTS `footer_settings`;

CREATE TABLE `footer_settings` (
  `setting_id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('text','textarea','url','email') DEFAULT 'text',
  `is_active` enum('Active','InActive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `footer_settings` */

insert  into `footer_settings`(`setting_id`,`setting_key`,`setting_value`,`setting_type`,`is_active`,`created_at`,`updated_at`) values 
(1,'company_name','Verdant Vibes','text','Active','2025-09-09 21:23:24',NULL),
(2,'company_description','Nature, Travel, and Green Living.','textarea','Active','2025-09-09 21:23:24',NULL),
(3,'company_email','info@verdantvibes.com','email','Active','2025-09-09 21:23:24',NULL),
(4,'company_phone','+1-234-567-8900','text','Active','2025-09-09 21:23:24',NULL),
(5,'company_address','123 Nature Street, Green City, GC 12345','textarea','Active','2025-09-09 21:23:24',NULL),
(6,'copyright_text','Verdant Vibes','text','Active','2025-09-09 21:23:24',NULL);

/*Table structure for table `post` */

DROP TABLE IF EXISTS `post`;

CREATE TABLE `post` (
  `post_id` int(11) NOT NULL AUTO_INCREMENT,
  `blog_id` int(11) DEFAULT NULL,
  `post_title` varchar(200) NOT NULL,
  `post_summary` text NOT NULL,
  `post_description` longtext NOT NULL,
  `featured_image` text DEFAULT NULL,
  `post_status` enum('Active','InActive') DEFAULT NULL,
  `is_comment_allowed` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`post_id`),
  KEY `blog_id` (`blog_id`),
  CONSTRAINT `post_ibfk_1` FOREIGN KEY (`blog_id`) REFERENCES `blog` (`blog_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `post` */

insert  into `post`(`post_id`,`blog_id`,`post_title`,`post_summary`,`post_description`,`featured_image`,`post_status`,`is_comment_allowed`,`created_at`,`updated_at`) values 
(19,9,'Serenity of Nature','A glimpse of nature’s pure beauty, offering peace and relaxation to the soul','<p data-start=\"232\" data-end=\"549\">Nature is a timeless source of inspiration and calm. From the soft whispers of the wind to the golden glow of the sunset, every element of nature speaks to the heart. Surrounded by greenery, flowing rivers, and chirping birds, it reminds us to slow down and appreciate the simple joys of life.</p>','68b9cc3a0cece.jpeg','Active',0,'2025-09-04 22:28:26',NULL),
(20,9,'The Power of Computers','Exploring the evolution and impact of computers in modern life','<p data-start=\"221\" data-end=\"582\">Computers have revolutionized the way we work, learn, and communicate. From solving complex problems in seconds to connecting people across the globe, they are at the heart of every innovation. Whether it’s programming, gaming, or daily tasks, computers continue to shape the future with their speed, accuracy, and endless possibilities</p>','68b9cc75b3451.jpg','Active',1,'2025-09-04 22:29:25',NULL);

/*Table structure for table `post_atachment` */

DROP TABLE IF EXISTS `post_atachment`;

CREATE TABLE `post_atachment` (
  `post_atachment_id` int(11) NOT NULL AUTO_INCREMENT,
  `post_id` int(11) DEFAULT NULL,
  `post_attachment_title` varchar(200) DEFAULT NULL,
  `post_attachment_path` text DEFAULT NULL,
  `is_active` enum('Active','InActive') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`post_atachment_id`),
  KEY `fk1` (`post_id`),
  CONSTRAINT `fk1` FOREIGN KEY (`post_id`) REFERENCES `post` (`post_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `post_atachment` */

/*Table structure for table `post_category` */

DROP TABLE IF EXISTS `post_category`;

CREATE TABLE `post_category` (
  `post_category_id` int(11) NOT NULL AUTO_INCREMENT,
  `post_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`post_category_id`),
  KEY `post_id` (`post_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `post_category_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `post` (`post_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `post_category_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `category` (`category_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `post_category` */

insert  into `post_category`(`post_category_id`,`post_id`,`category_id`,`created_at`,`updated_at`) values 
(16,19,2,'2025-09-04 22:28:26',NULL),
(17,20,1,'2025-09-04 22:29:25',NULL);

/*Table structure for table `post_comment` */

DROP TABLE IF EXISTS `post_comment`;

CREATE TABLE `post_comment` (
  `post_comment_id` int(11) NOT NULL AUTO_INCREMENT,
  `post_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `is_active` enum('Active','InActive') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`post_comment_id`),
  KEY `user_id` (`user_id`),
  KEY `post_id` (`post_id`),
  CONSTRAINT `post_comment_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `post_comment_ibfk_2` FOREIGN KEY (`post_id`) REFERENCES `post` (`post_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `post_comment` */

/*Table structure for table `role` */

DROP TABLE IF EXISTS `role`;

CREATE TABLE `role` (
  `role_id` int(11) NOT NULL AUTO_INCREMENT,
  `role_type` varchar(50) NOT NULL,
  `is_active` enum('Active','InActive') DEFAULT 'Active',
  PRIMARY KEY (`role_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `role` */

insert  into `role`(`role_id`,`role_type`,`is_active`) values 
(1,'Admin','Active'),
(2,'User','Active');

/*Table structure for table `setting` */

DROP TABLE IF EXISTS `setting`;

CREATE TABLE `setting` (
  `setting_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `setting_key` varchar(100) DEFAULT NULL,
  `setting_value` varchar(100) DEFAULT NULL,
  `setting_status` enum('Active','InActive') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`setting_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `setting_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `setting` */

/*Table structure for table `slider` */

DROP TABLE IF EXISTS `slider`;

CREATE TABLE `slider` (
  `slider_id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_active` enum('Active','InActive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`slider_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `slider` */

insert  into `slider`(`slider_id`,`title`,`description`,`image_path`,`is_active`,`created_at`) values 
(5,'Peaceful Forest','Experience the calm and serenity of lush green forests.','slide_68b96d3272f778.99184914.jpeg','Active','2025-09-04 15:42:58'),
(6,'Majestic Mountains','Feel the power and beauty of towering mountains.','slide_68b96d62d555d7.38705235.jpg','Active','2025-09-04 15:43:46'),
(7,'Tranquil Lake','A peaceful escape with reflections of the sky and trees','slide_68b96d9e85e1c5.97366661.jpeg','Active','2025-09-04 15:44:46');

/*Table structure for table `social_links` */

DROP TABLE IF EXISTS `social_links`;

CREATE TABLE `social_links` (
  `link_id` int(11) NOT NULL AUTO_INCREMENT,
  `platform` varchar(50) NOT NULL,
  `url` varchar(255) NOT NULL,
  `icon_class` varchar(100) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` enum('Active','InActive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`link_id`),
  UNIQUE KEY `platform` (`platform`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `social_links` */

insert  into `social_links`(`link_id`,`platform`,`url`,`icon_class`,`display_order`,`is_active`,`created_at`,`updated_at`) values 
(1,'Whatsapp','https://cursor.com/dashboard','whatsapp',1,'Active','2025-09-09 21:23:24','2025-09-09 21:51:57'),
(2,'Instagram','#','fab fa-instagram',2,'Active','2025-09-09 21:23:24',NULL),
(3,'Twitter','#','fab fa-twitter',3,'Active','2025-09-09 21:23:24',NULL),
(4,'YouTube','https://www.youtube.com','fab fa-youtube',4,'Active','2025-09-09 21:23:24','2025-09-10 15:01:45'),
(5,'LinkedIn','#','fab fa-linkedin',5,'Active','2025-09-09 21:23:24',NULL);

/*Table structure for table `subscribers` */

DROP TABLE IF EXISTS `subscribers`;

CREATE TABLE `subscribers` (
  `subscriber_id` int(11) NOT NULL AUTO_INCREMENT,
  `subscriber_name` varchar(255) NOT NULL,
  `subscriber_email` varchar(255) NOT NULL,
  `contact_phone` varchar(30) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `subscription_status` enum('Active','InActive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`subscriber_id`),
  UNIQUE KEY `subscriber_email` (`subscriber_email`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `subscribers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `subscribers` */

insert  into `subscribers`(`subscriber_id`,`subscriber_name`,`subscriber_email`,`contact_phone`,`user_id`,`subscription_status`,`created_at`,`updated_at`) values 
(2,'','iqra@gmail.com','03213926674',NULL,'Active','2025-09-10 15:23:07',NULL);

/*Table structure for table `subscription_settings` */

DROP TABLE IF EXISTS `subscription_settings`;

CREATE TABLE `subscription_settings` (
  `setting_id` int(11) NOT NULL AUTO_INCREMENT,
  `form_title` varchar(255) DEFAULT 'Subscribe to our Newsletter',
  `form_description` text DEFAULT NULL,
  `button_text` varchar(100) DEFAULT 'Subscribe',
  `success_message` text DEFAULT 'Thank you for subscribing!',
  `is_active` enum('Active','InActive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `subscription_settings` */

insert  into `subscription_settings`(`setting_id`,`form_title`,`form_description`,`button_text`,`success_message`,`is_active`,`created_at`,`updated_at`) values 
(1,'Subscribe to our Newsletter','Get the latest updates on nature, travel, and green living tips delivered to your inbox.','Subscribe','Thank you for subscribing! You will receive our newsletter soon.','Active','2025-09-09 21:23:24',NULL),
(2,'Subscribe to our Newsletter','Get the latest updates on nature, travel, and green living tips delivered to your inbox.','Subscribe','Thank you for subscribing! You will receive our newsletter soon.','Active','2025-09-09 21:30:38',NULL);

/*Table structure for table `team_members` */

DROP TABLE IF EXISTS `team_members`;

CREATE TABLE `team_members` (
  `member_id` int(11) NOT NULL AUTO_INCREMENT,
  `member_name` varchar(100) NOT NULL,
  `member_position` varchar(100) NOT NULL,
  `member_description` text DEFAULT NULL,
  `member_image` varchar(255) DEFAULT NULL,
  `member_email` varchar(100) DEFAULT NULL,
  `member_phone` varchar(20) DEFAULT NULL,
  `member_social_linkedin` varchar(255) DEFAULT NULL,
  `member_social_twitter` varchar(255) DEFAULT NULL,
  `member_social_instagram` varchar(255) DEFAULT NULL,
  `member_status` enum('Active','InActive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`member_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `team_members` */

insert  into `team_members`(`member_id`,`member_name`,`member_position`,`member_description`,`member_image`,`member_email`,`member_phone`,`member_social_linkedin`,`member_social_twitter`,`member_social_instagram`,`member_status`,`created_at`,`updated_at`) values 
(1,'Sana Lashari','Founder & Content Creator','Passionate about nature and sustainable living. Sana founded Nature Vibes to share her love for the environment and inspire others to live more consciously.','images/profile2.jpg','sana@naturevibes.com','+92-300-1234567','https://linkedin.com/in/sanalashari','https://twitter.com/sanalashari','https://instagram.com/sanalashari','Active','2025-09-06 12:44:51',NULL),
(2,'Mujahid Ali','Travel Blogger','An adventure seeker and travel enthusiast, Mujahid documents his journeys across Pakistan and beyond. His vivid storytelling and stunning photography capture the essence of each destination.','images/profile.jpg','mujahid@naturevibes.com','+92-301-2345678','https://linkedin.com/in/mujahidali','https://twitter.com/mujahidali','https://instagram.com/mujahidali','Active','2025-09-06 12:44:51',NULL),
(3,'Hira Fatima','Green Food Specialist','A certified nutritionist and sustainable food advocate, Hira specializes in plant-based recipes and eco-friendly cooking methods.','images/profile1.jpg','hira@naturevibes.com','+92-302-3456789','https://linkedin.com/in/hirafatima','https://twitter.com/hirafatima','https://instagram.com/hirafatima','Active','2025-09-06 12:44:51',NULL),
(4,'Wali Lashari','Wildlife Photographer','A professional wildlife photographer with a deep passion for conservation. Ahmad captures the beauty of Pakistan\'s diverse wildlife and raises awareness about environmental protection.','images/profile.jpg','ahmad@naturevibes.com','+92-303-4567890','https://linkedin.com/in/ahmadhassan','https://twitter.com/ahmadhassan','https://instagram.com/ahmadhassan','Active','2025-09-06 12:44:51','2025-09-06 12:49:27');

/*Table structure for table `user` */

DROP TABLE IF EXISTS `user`;

CREATE TABLE `user` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) DEFAULT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(50) DEFAULT NULL,
  `password` text NOT NULL,
  `gender` enum('Male','Female') DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `user_image` text DEFAULT NULL,
  `address` text DEFAULT NULL,
  `is_approved` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `is_active` enum('Active','InActive') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `user_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `role` (`role_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `user` */

insert  into `user`(`user_id`,`role_id`,`first_name`,`last_name`,`email`,`password`,`gender`,`date_of_birth`,`user_image`,`address`,`is_approved`,`is_active`,`created_at`,`updated_at`) values 
(2,NULL,'mujahid','panhwar','mujahid@gmail.com','$2y$10$3H2s9Bh8e/V8RToOXaXtou.6ZFHqAOzr5gl3HfaBFWJuEFaS4c.C2','Male','2025-05-10','uploads/1747085196_card2.jpeg','sindh university housing societ phase 2 a 81 jamshoro','Approved','Active','2025-05-23 00:12:07',NULL),
(3,NULL,'mujahid','ali','mujahidali@gmail.com','$2y$10$kd/zPY7TGj2Sv.P.3h22XONciwI10rw/lXXgseY3nExwsxDK5dRIy','Male','2025-05-09','uploads/1747158196_food1.jpeg','sindh university housing societ phase 2 a 81 jamshoro','Pending',NULL,'2025-05-13 22:43:16',NULL),
(4,NULL,'anza','lashari','anza@gmail.com','$2y$10$DRr1zcVEBBn1uEcepQaMquwnGj9MLjjksBunf.m/UjLNJh1Sz8aRG','Female','2025-05-01','uploads/1747158361_food.jpeg','sindh university housing societ phase 2 a 81 jamshoro','Pending',NULL,'2025-05-13 22:46:01',NULL),
(6,NULL,'ali','Khan','ali@gmail.com','$2y$10$MDU7tTSTXiyCoxbxtuk3Zu0/Occv.KJG.c82dtKM2zKh/DctiADrm','Male','2025-01-02','uploads/1747159376_slider3.jpeg','jamshoro','Pending',NULL,'2025-05-13 23:02:56',NULL),
(7,NULL,'rameesa','lashari','rameesa@gmail.com','$2y$10$I7RF2OGZTF3cuVE.GPSzt.nCU61peyEiol8JiNt0VQWTHfS2AVnyu','Female','2025-05-02','uploads/1747159945_food.jpeg','hyderabad','Pending',NULL,'2025-05-13 23:12:25',NULL),
(8,NULL,'mujahid','panhwar','mujahid@gmail.com','$2y$10$SfAr.C8aqH.dFS6onvPiPOn7tl1UmFez.2tO2YwQRItCFbiDUeRlm','Male','2025-05-03','uploads/1747160032_slider3.jpeg','hyderabad','Pending',NULL,'2025-05-13 23:13:52',NULL),
(9,NULL,'jan','lashari','jan@gmail.com','$2y$10$yvHB5ZawbSoDP8jKU8ouEeBtDh2qzRgX3SJLy7PlL1VhRye/kiQoG','Male','2025-05-02','uploads/1747247362_travel.jpeg','jamshoro','Pending',NULL,'2025-05-14 23:29:22',NULL),
(10,NULL,'wali','lashari','wali@gmail.com','$2y$10$y0lcMBBMGC/6pjecvORhzu9HgtOuKIcjhxV4lRzX7NTdNXEjV7bSO','Male','2025-05-01','uploads/1747247849_food1.jpeg','hyderabad','Pending',NULL,'2025-05-14 23:37:29',NULL),
(11,1,'mujahid','panhwar','mujahid@gmail.com','$2y$10$wJWQccBlnAjMT53EZ8XUcO0JOIBstlGZYVDfZLFeclvAOWRyTtZzi','Male','2025-05-01','uploads/1747250097_travel.jpeg','hyderabad','Pending',NULL,'2025-09-02 15:42:04',NULL),
(12,NULL,'','',NULL,'',NULL,NULL,NULL,NULL,'Approved',NULL,'2025-05-23 01:56:07',NULL),
(13,NULL,'nadeem','ali','nadeem@gmail.com','$2y$10$MhZrPUvpLCQnlIF51lQEKe1TmS/MjlD9v0JtAtx6JTQyWvHrh4mSS','Male','2025-05-01','uploads/1747335431_food.jpeg','hyderabad','Approved','Active','2025-05-16 23:16:14',NULL),
(14,NULL,'nadeem','ali','nadeem@gmail.com','$2y$10$6ke.gO2lwa8QrQ90K.tOquaEBlp2vWXHw2PwtakSkemAIcTCYYdH.','Male','2025-05-01','uploads/1747335712_food1.jpeg','hyderabad','Pending',NULL,'2025-05-16 00:01:52',NULL),
(15,NULL,'nadeem','ali','nadeem@gmail.com','$2y$10$gt2pIEYqQ44VviGs/lQvOuvv9DzkBjOQecovjkKjtYDoIyeCUVg7K','Male','2025-05-01','uploads/1747335743_food1.jpeg','hyderabad','Pending',NULL,'2025-05-16 00:02:23',NULL),
(16,NULL,'mujahid','lashari','mujahid@gmail.com','$2y$10$3lE.H4dnApEbeBmjn.iRTuwozLAOnJGD.Qg9MsrTen6bPQp/p1yY.','Male','2025-05-02','uploads/1747336109_food.jpeg','jamshoro','Pending',NULL,'2025-05-16 00:08:29',NULL),
(17,NULL,'mujahid','ali','mujahid@gmail.com','$2y$10$FUOXwubRYd4cTlcOzAd.6uoVlXZj9YLvqryWWCPISGn8rOTFJ7Gb2','Male','2025-01-02','uploads/1747337842_travel.jpeg','jamshoro','Pending',NULL,'2025-05-16 00:37:22',NULL),
(18,NULL,'farhan','ali','farhan@gmail.com','$2y$10$Qu4mRskU4GBBxjmvH55wm.udSsEZxPPc6CCl3PcKASvm94o7l3uWm','Male','2025-05-01','uploads/1747338310_food.jpeg','sindh university housing societ phase 2 a 81 jamshoro','Pending',NULL,'2025-05-16 00:45:10',NULL),
(19,NULL,'haider','ali','haider@gmail.com','$2y$10$NLLhGuoSonzHkRXiyxHq0ekEkjUx2JZJV/64b2yrpVny6Fh6NRGsu','Male','2025-05-14','uploads/1747340570_food1.jpeg','jamshoro','Pending',NULL,'2025-05-16 01:22:50',NULL),
(24,NULL,'mujahid','panhwar','mujahid@gmail.com','$2y$10$cpdjm7a/9P6K0BYrt9K0peLOCwKZEzHOwW25qTK3yHjwpFKpDWWym','Male','2025-05-02','travel.jpeg','jamshoro','Pending',NULL,'2025-05-16 02:17:33',NULL),
(25,NULL,'mujahid','panhwar','mujahid@gmail.com','$2y$10$PDEvonjYzYyk9/tg1cQBsuLcL1y7mUVgPksvEqHOpJhFA67t2FpwC','Male','2025-05-02','travel.jpeg','jamshoro','Pending',NULL,'2025-05-16 02:17:40',NULL),
(26,NULL,'mujahid','panhwar','mujahid@gmail.com','$2y$10$vFe9tjO96/jwybhBA3cshu1QGPEhlueSI1MGVh1zbp7EkC62ZA3Pe','Male','2025-05-02','travel.jpeg','jamshoro','Pending',NULL,'2025-05-16 02:17:47',NULL),
(27,NULL,'mujahid','panhwar','mujahid@gmail.com','$2y$10$tpJ/mWSR5PF/DZt1JYeKk.53fndzBWqj/kIIlaqNTynR7ML1.uYWq','Male','2025-05-02','travel.jpeg','jamshoro','Pending',NULL,'2025-05-16 02:17:52',NULL),
(28,NULL,'mujahid','lashari','mujahid@gmail.com','$2y$10$Fbxzr0rS0RwZN6hvDLTtPuuCLYWef6M.ouPM7zdsAXqvgCAwLaCV.','Male','2025-05-02','food.jpeg','jamshoro','Pending',NULL,'2025-05-16 02:26:51',NULL),
(29,NULL,'mujahid','lashari','mujahid@gmail.com','$2y$10$MKcpEF4QHUSOPWKRWeuNF.eq0UTi9KPk/KwiTcoHSpTKSgD06tD6y','Male','2025-05-01','food1.jpeg','jamshoro','Pending',NULL,'2025-05-16 03:02:33',NULL),
(30,NULL,'rabia','lashari','rabia@gmail.com','$2y$10$9FxdITUYCXgzdCI1t19FKeFtgu/7O7cKNc8lI4zvpiplKq9vLu4U6','Female','2025-05-01','uploads/1747347131_card2.jpeg','jamshoro','Pending',NULL,'2025-05-16 03:12:11',NULL),
(31,NULL,'iqra','ali','iqar@gmail.com','$2y$10$WwATJjgLhToh76/SfbZdx.DR0bKXmvuv1Gdha5pJ1o2f8HoJx4bkW','Female','2025-05-01','card2.jpeg','jamshoro','Pending',NULL,'2025-05-16 03:21:45',NULL),
(32,NULL,'wali','lashari','wali@gmail.com','$2y$10$dRw/kbn4iiCw6ip1EUpInuIR..CRx9.KMk3nx1Lo6grxZkgKMx.Ee','Male','2025-05-02','food.jpeg','jamshoro','Pending',NULL,'2025-05-16 03:23:58',NULL),
(33,NULL,'jan','lashari','jan@gmail.com','$2y$10$pxvkVcAEqZLXUxRnsN0uRuUs6QppSH.opmUavswh3ADfkYBF30AEG','Male','2025-05-01','uploads/1747415969_food.jpeg','sindh university housing societ phase 2 a 81 jamshoro','Pending',NULL,'2025-05-16 22:19:29',NULL),
(34,1,'zain','panhwar','zain@gmail.com','$2y$10$zGm0iuUIz2PBEKEGO30chuVSMBsBuiiBSE4KuDs2j0dKw9pCmfD9e','Male','2025-05-02','uploads/1747417703_backpacker-standing-sunrise-viewpoint-ja-bo-village-mae-hong-son-province-thailand.jpg','bhan','Approved','Active','2025-05-16 23:31:03',NULL),
(35,2,'halar','lashari','halar@gmail.com','$2y$10$DfDLiKCmoRIrW3eft6b92eERHGTvF7QK1XS71eQgJhqZ0X56EUioa','Male','2025-05-02','uploads/1747419362_food.jpeg','jamshoro','Approved','Active','2025-05-23 02:32:31',NULL),
(36,NULL,'bariqa','lashari','bariqa@gmail.com','$2y$10$QG99OOH4jpVQ8XOyyR2vmegNpzT5Q/z4afNUJLrAB.QCIg8qo1pZK','Female','2025-05-03','uploads/1747421532_travel.jpeg','hyderabad','Pending',NULL,'2025-05-16 23:52:12',NULL),
(37,NULL,'shahzaib','ali','shahzaib@gmail.com','$2y$10$WLewQsQfwLUp506qYNwP9ebdZLxC1tu8MZZKXZKje9byRKg7Al3Ri','Male','2025-05-01','uploads/1747428163_0234.PNG','sindh university housing societ phase 2 a 81 jamshoro','Approved',NULL,'2025-05-23 23:03:31',NULL),
(38,2,'haider','ali','haider@gmail.com','$2y$10$pPne6Ee9s7qykdfvSg60/ONS9mO1ARvJPSKgJZzhnx3x8zYT.kQUy','Male','2025-05-02','food1.jpeg','hyderabad','Rejected','Active','2025-05-23 23:03:46',NULL),
(39,NULL,'mujahid','lashari','mujahid@gmail.com','$2y$10$blU630TpNdfOHXK0WCCkWePIuHt9kW7.l6EwiFLmexO0R8CmwAIKW','Male','2025-05-01','1747679870_Sana _Lashari_4150407502118 (1).pdf','jamshoro','Approved',NULL,'2025-05-23 23:03:39',NULL),
(40,NULL,'iqra','ali','iqra@gmail.com','$2y$10$hhB4co3w.TyY10AOms05I.86p9..i3fngyFkg/B94c4zoRmUzFPQ.','Female','2025-05-01','1747680147_Sana _Lashari_4150407502118.pdf','hyderabad','Approved',NULL,'2025-05-23 23:03:54',NULL),
(41,NULL,'wali','lashari','wali@gmail.com','$2y$10$wXeUUCsOGF97GbbUX3kWYOr18hpbwl/SmQLjTkGGgR1TKvzjknsKS','Male','2025-05-03','1747680697_Sana _Lashari_4150407502118 (1).pdf','jamshoro','Pending',NULL,'2025-05-19 23:51:37',NULL),
(42,NULL,'iqra','panhwar','iqra@gmail.com','$2y$10$Ufq1CttX5xGrvHK9Bhtiv.a.lRB1nVuG6RqnFmh.vHQLjQMsc4xQi','Female','2025-05-01','1747681983_Sana _Lashari_4150407502118 (1).pdf','jamshoro','Approved',NULL,'2025-05-23 23:04:00',NULL),
(43,NULL,'mujahid','lashari','mujahidli@gmail.com','$2y$10$MUNcKrad9XesoRhnF2QqjuuE7gH88tYQY5vA1YHg8qK2dhNVqnpFy','Male','2025-05-02','1747682497_Sana _Lashari_4150407502118 (1).pdf','jamshoro','Approved',NULL,'2025-05-23 23:04:02',NULL),
(44,NULL,'farhan','ali','farhan@gmail.com','$2y$10$OMdrXUjKMUEBt3vZecJnheGWDDA5fT/Aeo4jug4.SSlBoQtdHiW7S','Male','2025-05-02','1747682857_Sana _Lashari_4150407502118 (1).pdf','jamshoro','Rejected',NULL,'2025-05-23 23:04:04',NULL),
(45,NULL,'mujahid','panhwar','mujahid@gmail.com','$2y$10$8MUIQ4oT9DTUdM8DC6tIAenruD5a3WMie2PDQjbDswwy7dCZcJuJG','Male','2025-05-01','1747684848_Sana _Lashari_4150407502118 (1).pdf','jamshoro','Approved',NULL,'2025-05-23 23:04:06',NULL),
(46,NULL,'wali','lashari','wali@gmail.com','$2y$10$nLn.KYPcvChsmqqu.MseD.1tgVm.a6DV6QUkPkeongvfqCvu2mBLW','Male','2025-05-06','1747685833_Sana _Lashari_4150407502118 (1).pdf','jamshoro','Approved','Active','2025-05-26 04:33:16',NULL),
(47,NULL,'mujahid','panhwar','mujahid@gmail.com','$2y$10$V8WLXvaoI4Yft/wFdNn16OC3Ya9k1sYEH.yKGwcYpVfIN1kCDvmj6','Male','2025-05-03','1747686317_Sana _Lashari_4150407502118 (1).pdf','jamshoro','Approved','Active','2025-09-01 23:35:09',NULL),
(48,2,'halo','ali','halo@gmail.com','$2y$10$XTxCsLVHnBomyU8dAtSMYuE/HbN8HeIeASEYkyZJNwOpUCvZvWM2y','Male','2025-05-03','1747737763_Online_Blogging_Application_ERD.png','jamshoro','Approved','Active','2025-05-26 04:33:11',NULL),
(49,2,'ali','khan','ali@gmail.com','$2y$10$bVyf/eOdFqLc9cBb8uKO4usM49CuOcImRutwo/kuxZBA/7mBomWJy','Male','2025-05-01','1747738272_Online_Blogging_Application_ERD.png','jamshoro','Approved',NULL,'2025-05-23 23:12:29',NULL),
(50,NULL,'wali','ali','wali@gmail.com','$2y$10$rQo.kaef08F/x/EZbhwhFejlVvovhLzmpuU4hGGTToyP.5ajordWu','Male','2025-05-08','1747740054_Online_Blogging_Application_ERD.png','jamshoro','Approved','Active','2025-05-22 01:53:51',NULL),
(51,1,'iqra','ali','iqra@gmail.com','$2y$10$kh4G9nN3KHAYd10n3XRpjuIzDVBgtJWYVMj1qjz838QPph50sW7IO','Female','2025-05-02','uploads/1747860801_pi.PNG','sindh university housing societ phase 2 a 81 jamshoro','Pending',NULL,'2025-05-22 01:54:18',NULL),
(52,2,'dua','ali','dua@gmail.com','$2y$10$MgKnqp2XtbI4PTDnSrMNbuPvJ.2wIzgwT.YrJRyphQm5CU.JRSs9O','Female','2025-05-02',NULL,'sindh university housing societ phase 2 a 81 jamshoro','Pending','Active','2025-05-23 01:44:01',NULL),
(53,2,'fatima','ali','fatima@gmail.com','$2y$10$3WeHJQk.RMNz/CloXbTz4.n/eaekyVp82QMIeeKH/2mmfRMSFUgHy','Female','2025-05-02',NULL,'hyderabad','Approved','Active','2025-09-04 00:03:47',NULL),
(54,2,'jaweria','ali','jaweria@gmail.com','$2y$10$w5zu6zWHlqv36O4M5wPhGuLPgvkDVXghXnrAlNHd0bPQ1Bbfx2x8m','Female','2025-05-02','uploads/1747950299_ase.PNG','hyderabad','Approved','Active','2025-05-23 02:46:59',NULL),
(55,1,'ayesha','lashari','ayesha@gmail.com','$2y$10$CNLgC/Jfd8/CxwJiU9gdDuA4P7pQpW8wvtTR9qSm9hInw3dblkSqm','Female','2025-02-11','uploads/1756751444_dave-phillips-3QFKuAk6OM0-unsplash.jpg','sindh university housing societ phase 2 a 81 jamshoro','Approved','Active','2025-09-01 23:34:19',NULL),
(56,NULL,'','',NULL,'',NULL,NULL,NULL,NULL,'Approved',NULL,'2025-09-01 23:32:27',NULL),
(57,1,'sana','panhwar','sana1@gmail.com','$2y$10$8AvIj/Uc2tLZlwjzlFM.ZeF0emRlufWXgWLERUXkTr/oDE.gY1Dze','Female','2025-05-23','uploads/1757153349_profile1.jpg','hyderabad','Approved','Active','2025-09-14 16:40:31',NULL),
(58,2,'Iqra','lashari','iqra1@gmail.com','$2y$10$r5UTsPiwFshfn/8jjx3Hhe4IjGSKqLwfWqveq18YWbSnvhgxa4V/u','Female','2025-06-18','uploads/1757153349_profile1.jpg','jamshoro','Approved','Active','2025-09-06 15:10:14',NULL),
(59,2,'Anza','lashari','anza1@gmail.com','$2y$10$cZxwbAP0zzckReeDGqI5eeXQBVkAjZzIdF4vYZCyiOfFR1xBG4TiO','Female','2025-09-03','uploads/1757848416_card2.jpeg','jamshoro','Pending',NULL,'2025-09-14 16:13:36',NULL),
(60,2,'wali','lashari','wali1@gmail.com','$2y$10$kTTUq4VRkmSc5dcjMGnmwujcIpKFgX0/tzNAM4zkMUMr6X95ffnDe','Female','2025-09-03','uploads/1757850174_profile1.jpg','hyderabad','Approved','Active','2025-09-14 16:46:24',NULL);

/*Table structure for table `user_feedback` */

DROP TABLE IF EXISTS `user_feedback`;

CREATE TABLE `user_feedback` (
  `feedback_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `user_email` varchar(100) DEFAULT NULL,
  `subject` varchar(150) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`feedback_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `user_feedback_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `user_feedback` */

insert  into `user_feedback`(`feedback_id`,`user_id`,`user_name`,`user_email`,`subject`,`feedback`,`created_at`) values 
(1,35,'halar lashari','halar@gmail.com',NULL,'its good website','2025-05-26 02:01:32'),
(2,NULL,'haider','haider@gmail.com',NULL,'it is excellent webiste','2025-05-26 02:22:00'),
(3,33,'Sana Baloch','sana@gmail.com',NULL,'it is a good website','2025-09-01 23:25:41'),
(4,53,'fatima ali','fatima@gmail.com',NULL,'its is good wesite','2025-09-04 14:44:07'),
(5,NULL,'haider','haider@gmail.com',NULL,'good website','2025-09-08 14:41:07'),
(6,NULL,'sana','sana@gmail.com','sign up issue','its is a good website','2025-09-08 23:38:20'),
(7,NULL,'iqra','iqra@gmail.com','General Inquiry','its is bad website','2025-09-08 23:46:51'),
(8,NULL,'haider','sana@gmail.com','General Inquiry','its is good website','2025-09-08 23:55:21'),
(9,NULL,'fatima','fatima@gmail.com','Sign up Issue','issue is websitte','2025-09-09 14:48:41'),
(10,60,'wali lashari','wali1@gmail.com','Bug Report','website error','2025-09-14 16:47:49');

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
