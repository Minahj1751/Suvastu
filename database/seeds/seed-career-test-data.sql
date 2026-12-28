-- ======================================================================
-- Suvastu Real Estate — Career module TEST / DEMO seed data
-- Safe to re-run: posts are matched by job_title and skipped if present.
-- Applications reference posts via job_title subqueries so IDs don't matter.
-- Delete rows manually when done testing (applications cascade on post delete).
-- ======================================================================

SET NAMES utf8mb4;

-- Make sure the career page is enabled
INSERT INTO career_settings (id, is_enabled) VALUES (1, 1)
ON DUPLICATE KEY UPDATE is_enabled = 1;

-- ---------- Job posts: one of each state ----------

-- 1. Published + active, deadline far in the future  -> visible on /career
INSERT INTO career_posts
    (job_title, department, employment_type, location, vacancies,
     short_description, full_description, responsibilities,
     education_requirements, experience_requirements, additional_requirements,
     salary, benefits, application_email, application_deadline,
     publication_status, is_active)
SELECT 'Sales Executive', 'Sales', 'Full-time', 'Dhaka Head Office', 3,
     'Join our sales team and help clients find their dream property across Suvastu''s premium real estate portfolio.',
     '<p>We are looking for a motivated <strong>Sales Executive</strong> to join our growing sales team. You will be the first point of contact for prospective buyers and investors.</p><h3>What you will do</h3><ul><li>Handle customer inquiries and site visits</li><li>Prepare quotations and negotiate deals</li><li>Maintain CRM records and follow-ups</li></ul>',
     '<ul><li>Generate and qualify leads</li><li>Conduct property presentations</li><li>Close sales and maintain client relationships</li><li>Coordinate with marketing on campaigns</li></ul>',
     '<p>BBA / Bachelor''s degree in any discipline. Marketing or Real Estate background preferred.</p>',
     '<p>1-3 years of experience in real estate sales or related field. Fresh graduates with strong communication skills may apply.</p>',
     '<ul><li>Valid driving license is an advantage</li><li>Must be willing to work on rotational shifts</li><li>Strong negotiation and presentation skills</li></ul>',
     'BDT 35,000 - 55,000 / month (based on experience)',
     '<ul><li>Medical allowance</li><li>Performance bonus</li><li>Professional development support</li></ul>',
     'iminhajul649@gmail.com',
     CURDATE() + INTERVAL 30 DAY,
     'published', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM career_posts WHERE job_title = 'Sales Executive');

-- 2. Published + active, deadline soon               -> visible on /career
INSERT INTO career_posts
    (job_title, department, employment_type, location, vacancies,
     short_description, full_description, responsibilities,
     education_requirements, experience_requirements, additional_requirements,
     salary, benefits, application_email, application_deadline,
     publication_status, is_active)
SELECT 'Property Marketing Executive', 'Marketing', 'Contractual', 'Chattogram', 2,
     'Drive brand awareness and lead generation for our Chattogram projects through digital and offline campaigns.',
     '<p>We seek a <strong>Property Marketing Executive</strong> for our Chattogram office on a contractual basis (renewable based on performance).</p><h3>Scope</h3><ul><li>Manage social media and property portals</li><li>Organize project launch events</li><li>Coordinate with sales team on lead follow-up</li></ul>',
     '<ul><li>Create and schedule social media content</li><li>Run meta ads and measure ROI</li><li>Prepare monthly marketing reports</li><li>Liaise with design agencies</li></ul>',
     '<p>BBA in Marketing or Mass Communication. Digital marketing certification a plus.</p>',
     '<p>2+ years of marketing experience, preferably in real estate or BFSI.</p>',
     '<ul><li>Must own a laptop and smartphone</li><li>Fluent in English and Bengali</li></ul>',
     'BDT 30,000 / month + incentives',
     '<ul><li>Performance incentives</li><li>Flexible hybrid work option</li></ul>',
     'iminhajul649@gmail.com',
     CURDATE() + INTERVAL 7 DAY,
     'published', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM career_posts WHERE job_title = 'Property Marketing Executive');

-- 3. Draft                                                  -> hidden from public
INSERT INTO career_posts
    (job_title, department, employment_type, location, vacancies,
     short_description, full_description, responsibilities,
     education_requirements, experience_requirements, additional_requirements,
     salary, benefits, application_email, application_deadline,
     publication_status, is_active)
SELECT 'Interior Design Trainee', 'Operations', 'Part-time', 'Dhaka', 2,
     'Learn interior design fundamentals while supporting live project deliveries.',
     '<p>A part-time traineeship for aspiring interior designers. Work under senior designers on active projects.</p>',
     '<ul><li>Prepare mood boards and material palettes</li><li>Assist in site measurements</li><li>Update project documentation</li></ul>',
     '<p>Studying or graduate in Architecture / Interior Design / Fine Arts.</p>',
     '<p>Freshers welcome. Basic knowledge of AutoCAD or SketchUp preferred.</p>',
     '<ul><li>Portfolio or student project samples required</li><li>Available minimum 4 days/week</li></ul>',
     'BDT 15,000 / month stipend',
     '<ul><li>Mentorship by senior designers</li><li>Certificate of completion</li></ul>',
     'iminhajul649@gmail.com',
     CURDATE() + INTERVAL 45 DAY,
     'draft', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM career_posts WHERE job_title = 'Interior Design Trainee');

-- 4. Published but deactivated (is_active=0)               -> hidden from public, kept in admin
INSERT INTO career_posts
    (job_title, department, employment_type, location, vacancies,
     short_description, full_description, responsibilities,
     education_requirements, experience_requirements, additional_requirements,
     salary, benefits, application_email, application_deadline,
     publication_status, is_active)
SELECT 'Site Supervisor', 'Construction', 'Full-time', 'Sylhet', 1,
     'Oversee day-to-day construction activities and ensure quality and safety compliance.',
     '<p>We need an experienced <strong>Site Supervisor</strong> for our upcoming Sylhet residential project.</p>',
     '<ul><li>Supervise subcontractors and labor</li><li>Ensure construction quality standards</li><li>Submit daily progress reports</li></ul>',
     '<p>Diploma or degree in Civil Engineering / Construction Management.</p>',
     '<p>5+ years of site supervision experience in high-rise or residential projects.</p>',
     '<ul><li>Must be willing to relocate to Sylhet</li><li>Valid driving license required</li></ul>',
     'BDT 50,000 - 70,000 / month',
     '<ul><li>Accommodation support</li><li>Travel allowance</li></ul>',
     'iminhajul649@gmail.com',
     CURDATE() + INTERVAL 20 DAY,
     'published', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM career_posts WHERE job_title = 'Site Supervisor');

-- 5. Published but deadline already passed                 -> shows as Expired in admin
INSERT INTO career_posts
    (job_title, department, employment_type, location, vacancies,
     short_description, full_description, responsibilities,
     education_requirements, experience_requirements, additional_requirements,
     salary, benefits, application_email, application_deadline,
     publication_status, is_active)
SELECT 'HR Intern', 'Administration', 'Part-time', 'Remote', 1,
     'Support the HR team with recruitment coordination, onboarding and employee engagement activities.',
     '<p>A part-time internship for HR students. Remote-friendly with flexible hours.</p>',
     '<ul><li>Schedule interviews and coordinate candidates</li><li>Maintain employee records</li><li>Assist in onboarding documentation</li></ul>',
     '<p>Currently pursuing or recent graduate in HRM / Business Administration.</p>',
     '<p>Freshers welcome. Good written communication in English and Bengali.</p>',
     '<ul><li>Must have own laptop and stable internet</li><li>Minimum 20 hours/week</li></ul>',
     'Unpaid internship with stipend review after 3 months',
     '<ul><li>Certificate of internship</li><li>Flexible remote work</li></ul>',
     'iminhajul649@gmail.com',
     CURDATE() - INTERVAL 2 DAY,
     'expired', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM career_posts WHERE job_title = 'HR Intern');

-- ---------- Sample applications ----------
-- cv_storage_path values point at the demo PDFs generated in
-- app/storage/uploads/cvs/ (test-cv-*.pdf). On the live server these files
-- will not exist unless copied — real uploads create their own files.

INSERT INTO job_applications
    (career_post_id, candidate_name, candidate_email, cv_file_name, cv_storage_path,
     application_status, email_delivery_status, email_sent_at, email_last_error, created_at)
SELECT p.id, 'Rahim Uddin', 'rahim.uddin@example.com', 'Rahim_Uddin_CV.pdf', 'cvs/test-cv-rahim-uddin.pdf',
       'under_review', 'sent', NOW() - INTERVAL 2 DAY, NULL, NOW() - INTERVAL 3 DAY
FROM career_posts p WHERE p.job_title = 'Sales Executive'
  AND NOT EXISTS (SELECT 1 FROM job_applications a WHERE a.candidate_email = 'rahim.uddin@example.com' AND a.career_post_id = p.id);

INSERT INTO job_applications
    (career_post_id, candidate_name, candidate_email, cv_file_name, cv_storage_path,
     application_status, email_delivery_status, email_sent_at, email_last_error, created_at)
SELECT p.id, 'Nadia Karim', 'nadia.karim@example.com', 'Nadia_Karim_CV.pdf', 'cvs/test-cv-sadia-afrin.pdf',
       'new', 'failed', NULL, 'SMTP connect failed (test seed)', NOW() - INTERVAL 1 DAY
FROM career_posts p WHERE p.job_title = 'Sales Executive'
  AND NOT EXISTS (SELECT 1 FROM job_applications a WHERE a.candidate_email = 'nadia.karim@example.com' AND a.career_post_id = p.id);

INSERT INTO job_applications
    (career_post_id, candidate_name, candidate_email, cv_file_name, cv_storage_path,
     application_status, email_delivery_status, email_sent_at, email_last_error, created_at)
SELECT p.id, 'Tanvir Ahmed', 'tanvir.ahmed@example.com', 'Tanvir_Ahmed_CV.pdf', 'cvs/test-cv-tanvir-ahmed.pdf',
       'shortlisted', 'sent', NOW() - INTERVAL 4 DAY, NULL, NOW() - INTERVAL 5 DAY
FROM career_posts p WHERE p.job_title = 'Property Marketing Executive'
  AND NOT EXISTS (SELECT 1 FROM job_applications a WHERE a.candidate_email = 'tanvir.ahmed@example.com' AND a.career_post_id = p.id);

INSERT INTO job_applications
    (career_post_id, candidate_name, candidate_email, cv_file_name, cv_storage_path,
     application_status, email_delivery_status, email_sent_at, email_last_error, created_at)
SELECT p.id, 'Farhana Yeasmin', 'farhana.yeasmin@example.com', 'Farhana_Yeasmin_CV.pdf', 'cvs/test-cv-rahim-uddin.pdf',
       'rejected', 'sent', NOW() - INTERVAL 9 DAY, NULL, NOW() - INTERVAL 10 DAY
FROM career_posts p WHERE p.job_title = 'Property Marketing Executive'
  AND NOT EXISTS (SELECT 1 FROM job_applications a WHERE a.candidate_email = 'farhana.yeasmin@example.com' AND a.career_post_id = p.id);
