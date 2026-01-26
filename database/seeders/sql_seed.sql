-- Insert Departments
INSERT INTO departments (name, name_en, name_ar, created_at, updated_at) VALUES
('Dentistry', 'Dentistry', 'طب الأسنان', NOW(), NOW()),
('Cardiology', 'Cardiology', 'أمراض القلب', NOW(), NOW()),
('Dermatology', 'Dermatology', 'الأمراض الجلدية', NOW(), NOW())
ON DUPLICATE KEY UPDATE name=name;

-- Insert Specialties
INSERT INTO specialties (name, name_en, name_ar, department_id, created_at, updated_at) VALUES
('General Dentistry', 'General Dentistry', 'طب أسنان عام', 1, NOW(), NOW()),
('General Cardiology', 'General Cardiology', 'أمراض قلب عامة', 2, NOW(), NOW()),
('General Dermatology', 'General Dermatology', 'أمراض جلدية عامة', 3, NOW(), NOW())
ON DUPLICATE KEY UPDATE name=name;

-- Insert Users (Providers)
INSERT INTO users (name, phone, password, role, created_at, updated_at) VALUES
('Dr. Ahmed Hassan', '01112345001', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'provider', NOW(), NOW()),
('Dr. Sara Mohamed', '01112345002', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'provider', NOW(), NOW()),
('Dr. Khaled Ali', '01112345003', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'provider', NOW(), NOW()),
('Dr. Fatma Ibrahim', '01112345004', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'provider', NOW(), NOW()),
('Dr. Omar Youssef', '01112345005', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'provider', NOW(), NOW())
ON DUPLICATE KEY UPDATE name=name;

-- Get user IDs for providers
SET @user1 = (SELECT id FROM users WHERE phone = '01112345001');
SET @user2 = (SELECT id FROM users WHERE phone = '01112345002');
SET @user3 = (SELECT id FROM users WHERE phone = '01112345003');
SET @user4 = (SELECT id FROM users WHERE phone = '01112345004');
SET @user5 = (SELECT id FROM users WHERE phone = '01112345005');

-- Insert Providers
INSERT INTO providers (user_id, provider_type, department_id, specialty_id, verification_status, license_number, created_at, updated_at) VALUES
(@user1, 'doctor', 1, 1, 'approved', 'LIC-2026-0001', NOW(), NOW()),
(@user2, 'doctor', 2, 2, 'approved', 'LIC-2026-0002', NOW(), NOW()),
(@user3, 'doctor', 3, 3, 'approved', 'LIC-2026-0003', NOW(), NOW()),
(@user4, 'doctor', 1, 1, 'approved', 'LIC-2026-0004', NOW(), NOW()),
(@user5, 'doctor', 2, 2, 'approved', 'LIC-2026-0005', NOW(), NOW())
ON DUPLICATE KEY UPDATE user_id=user_id;

-- Get provider IDs
SET @prov1 = (SELECT id FROM providers WHERE user_id = @user1);
SET @prov2 = (SELECT id FROM providers WHERE user_id = @user2);
SET @prov3 = (SELECT id FROM providers WHERE user_id = @user3);
SET @prov4 = (SELECT id FROM providers WHERE user_id = @user4);
SET @prov5 = (SELECT id FROM providers WHERE user_id = @user5);

-- Insert Provider Schedules
INSERT INTO provider_schedules (provider_id, day, start_time, end_time, created_at, updated_at) VALUES
(@prov1, 'sunday', '09:00:00', '17:00:00', NOW(), NOW()),
(@prov1, 'tuesday', '09:00:00', '17:00:00', NOW(), NOW()),
(@prov1, 'thursday', '09:00:00', '17:00:00', NOW(), NOW()),
(@prov2, 'monday', '10:00:00', '18:00:00', NOW(), NOW()),
(@prov2, 'wednesday', '10:00:00', '18:00:00', NOW(), NOW()),
(@prov2, 'friday', '10:00:00', '18:00:00', NOW(), NOW()),
(@prov3, 'sunday', '14:00:00', '22:00:00', NOW(), NOW()),
(@prov3, 'tuesday', '14:00:00', '22:00:00', NOW(), NOW()),
(@prov3, 'thursday', '14:00:00', '22:00:00', NOW(), NOW()),
(@prov4, 'monday', '08:00:00', '16:00:00', NOW(), NOW()),
(@prov4, 'wednesday', '08:00:00', '16:00:00', NOW(), NOW()),
(@prov5, 'sunday', '12:00:00', '20:00:00', NOW(), NOW()),
(@prov5, 'thursday', '12:00:00', '20:00:00', NOW(), NOW())
ON DUPLICATE KEY UPDATE day=day;

-- Insert Coupons
INSERT INTO coupons (code, type, value, is_active, created_at, updated_at) VALUES
('SAVE10', 'percentage', 10, 1, NOW(), NOW()),
('FIXED50', 'fixed', 50, 1, NOW(), NOW()),
('WELCOME20', 'percentage', 20, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE code=code;

-- Insert Content Pages
INSERT INTO content_pages (title, slug, content, created_at, updated_at) VALUES
('About Us', 'about-us', 'Welcome to our medical platform. We provide quality healthcare services.', NOW(), NOW()),
('Terms and Conditions', 'terms', 'Please read these terms carefully before using our services.', NOW(), NOW()),
('Privacy Policy', 'privacy', 'Your privacy is important to us.', NOW(), NOW())
ON DUPLICATE KEY UPDATE slug=slug;
