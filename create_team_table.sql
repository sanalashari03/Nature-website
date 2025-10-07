-- Create team_members table
CREATE TABLE IF NOT EXISTS `team_members` (
  `member_id` int(11) NOT NULL AUTO_INCREMENT,
  `member_name` varchar(100) NOT NULL,
  `member_position` varchar(100) NOT NULL,
  `member_description` text,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert sample team member data
INSERT INTO `team_members` (`member_name`, `member_position`, `member_description`, `member_image`, `member_email`, `member_phone`, `member_social_linkedin`, `member_social_twitter`, `member_social_instagram`, `member_status`) VALUES
('Sana Lashari', 'Founder & Content Creator', 'Passionate about nature and sustainable living. Sana founded Nature Vibes to share her love for the environment and inspire others to live more consciously. With over 5 years of experience in content creation, she brings creativity and authenticity to every piece.', 'images/profile2.jpg', 'sana@naturevibes.com', '+92-300-1234567', 'https://linkedin.com/in/sanalashari', 'https://twitter.com/sanalashari', 'https://instagram.com/sanalashari', 'Active'),

('Mujahid Ali', 'Travel Blogger', 'An adventure seeker and travel enthusiast, Mujahid documents his journeys across Pakistan and beyond. His vivid storytelling and stunning photography capture the essence of each destination, inspiring readers to explore the world around them.', 'images/profile.jpg', 'mujahid@naturevibes.com', '+92-301-2345678', 'https://linkedin.com/in/mujahidali', 'https://twitter.com/mujahidali', 'https://instagram.com/mujahidali', 'Active'),

('Hira Fatima', 'Green Food Specialist', 'A certified nutritionist and sustainable food advocate, Hira specializes in plant-based recipes and eco-friendly cooking methods. She believes that what we eat directly impacts our planet and shares practical tips for a greener lifestyle.', 'images/profile1.jpg', 'hira@naturevibes.com', '+92-302-3456789', 'https://linkedin.com/in/hirafatima', 'https://twitter.com/hirafatima', 'https://instagram.com/hirafatima', 'Active'),

('Ahmad Hassan', 'Wildlife Photographer', 'A professional wildlife photographer with a deep passion for conservation. Ahmad captures the beauty of Pakistan\'s diverse wildlife and raises awareness about environmental protection through his powerful imagery and compelling stories.', 'images/profile.jpg', 'ahmad@naturevibes.com', '+92-303-4567890', 'https://linkedin.com/in/ahmadhassan', 'https://twitter.com/ahmadhassan', 'https://instagram.com/ahmadhassan', 'Active');
