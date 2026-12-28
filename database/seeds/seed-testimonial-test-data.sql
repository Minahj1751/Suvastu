-- ======================================================================
-- Suvastu Real Estate — Testimonials TEST / DEMO seed data
-- Safe to re-run: rows are matched by client_name and skipped if present.
-- Photos are optional; these seeds use initials avatars. Delete rows
-- manually when done testing.
-- ======================================================================

SET NAMES utf8mb4;

-- 1. Published + active, with project        -> shows on homepage carousel
INSERT INTO testimonials
    (client_name, client_designation, project_id, review_text, rating, review_date, display_order, status, is_active)
SELECT 'Tanvir Ahmed', 'Managing Director, Ahmed Builders', p.id,
     'Suvastu delivered our commercial space ahead of schedule with a finish quality that genuinely impressed our tenants. Their team communicates clearly at every stage — a rare thing in this industry.',
     5, '2026-11-18', 1, 'published', 1
FROM projects p WHERE p.name = 'Urban Square'
  AND NOT EXISTS (SELECT 1 FROM testimonials t WHERE t.client_name = 'Tanvir Ahmed');

-- 2. Published + active, no project, 4 stars -> shows on homepage carousel
INSERT INTO testimonials
    (client_name, client_designation, project_id, review_text, rating, review_date, display_order, status, is_active)
SELECT 'Nusrat Jahan', 'Homeowner', NULL,
     'We bought our first apartment through Suvastu and the whole process was transparent — from floor plans to the handover checklist. We finally feel settled in a home that was built to last.',
     4, '2026-10-02', 2, 'published', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM testimonials t WHERE t.client_name = 'Nusrat Jahan');

-- 3. Published + active, no photo, 5 stars  -> shows on homepage carousel
INSERT INTO testimonials
    (client_name, client_designation, project_id, review_text, rating, review_date, display_order, status, is_active)
SELECT 'Farhan Chowdhury', 'CEO, Vertex Retail', p.id,
     'The showroom space Suvastu built for us in Grand Horizon has become the anchor of our brand presence. Footfall exceeded our projections in the first quarter alone.',
     5, '2026-12-05', 3, 'published', 1
FROM projects p WHERE p.name = 'Grand Horizon'
  AND NOT EXISTS (SELECT 1 FROM testimonials t WHERE t.client_name = 'Farhan Chowdhury');

-- 4. Draft                                  -> hidden everywhere public
INSERT INTO testimonials
    (client_name, client_designation, project_id, review_text, rating, review_date, display_order, status, is_active)
SELECT 'Priya Rahman', 'Interior Consultant', NULL,
     'Draft testimonial — pending client approval before publishing.',
     4, NULL, 4, 'draft', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM testimonials t WHERE t.client_name = 'Priya Rahman');

-- 5. Published but deactivated               -> hidden on homepage, visible in admin
INSERT INTO testimonials
    (client_name, client_designation, project_id, review_text, rating, review_date, display_order, status, is_active)
SELECT 'Arif Hossain', 'Property Investor', NULL,
     'I have invested in three Suvastu projects over the years. Rental yields have been consistent and the property management support is genuinely hands-on.',
     5, '2026-08-21', 5, 'published', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM testimonials t WHERE t.client_name = 'Arif Hossain');
