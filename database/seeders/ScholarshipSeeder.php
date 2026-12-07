<?php

namespace Database\Seeders;

use App\Models\Scholarship;
use App\Models\ScholarshipDeadline;
use Illuminate\Database\Seeder;

/**
 * Hand-entered scholarships. Each entry was read on its official page on the
 * date in last_verified_at. Only facts stated on the source page are recorded;
 * anything the page does not say is left empty (null = unknown) rather than guessed.
 * Coverage fields: true = stated as covered, false = stated as not covered, null = unknown.
 */
class ScholarshipSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->entries() as $entry) {
            $milestones = $entry['milestones'] ?? [];
            unset($entry['milestones']);

            $s = Scholarship::firstOrNew(['source_url' => $entry['source_url']]);
            $s->fill($entry);
            $s->status = Scholarship::STATUS_APPROVED;
            $s->save();

            // rebuild milestones so re-seeding stays idempotent
            $s->deadlines()->delete();
            $created = [];
            foreach ($milestones as $key => $m) {
                $dependsOn = $m['depends_on'] ?? null;
                unset($m['depends_on']);
                $row = new ScholarshipDeadline($m);
                $row->scholarship_id = $s->id;
                $row->depends_on_id = $dependsOn ? ($created[$dependsOn] ?? null) : null;
                $row->save();
                $created[$key] = $row->id;
            }
        }
    }

    public function entries(): array
    {
        return [
            [
                'title_en' => 'Gaza-Palestine Postgraduate Taught Scholarship 2027',
                'title_ar' => 'منحة غزة-فلسطين للدراسات العليا (ماجستير مُدرَّس) 2027',
                'provider_en' => 'University of Sheffield',
                'provider_ar' => 'جامعة شيفيلد',
                'country' => 'United Kingdom',
                'level' => 'master',
                'field' => 'Any one-year full-time taught master\'s course',
                'description_en' => 'One scholarship for a taught postgraduate student currently in Gaza. Covers visa and health surcharge, evacuation costs (subject to UK government confirming evacuations), full tuition waiver, single en-suite room in halls, a £5,000 maintenance award (four instalments) and an exit award. Requires a conditional or unconditional offer before the deadline.',
                'description_ar' => 'منحة واحدة لطالب دراسات عليا موجود حاليا في غزة. تغطي الفيزا ورسوم التأمين الصحي، وتكاليف الإجلاء (بشرط تأكيد الحكومة البريطانية للإجلاء)، وإعفاء كامل من الرسوم الدراسية، وغرفة فردية في السكن الجامعي، ومبلغ معيشة 5,000 جنيه إسترليني (على أربع دفعات)، ومبلغ عند التخرج. يلزم الحصول على قبول مشروط أو غير مشروط قبل الموعد النهائي.',
                'covers_tuition' => true,
                'covers_stipend' => true,
                'covers_housing' => true,
                'covers_flights' => null,
                'deadline' => '2027-05-18',
                'eligible_nationalities' => ['Palestine'],
                'nationality_rules' => 'National of and currently residing in Gaza; self-funding and overseas fee status; no qualification equal to or higher than a master\'s; has not previously studied outside Gaza.',
                'language_rules' => 'Not stated on the scholarship page. Follow the course English requirements. Applications open end of March 2027; deadline 1pm UK time.',
                'source_url' => 'https://sheffield.ac.uk/international/fees-and-funding/scholarships/postgraduate/gaza',
                'last_verified_at' => '2026-12-07',
                'milestones' => [
                    'opens' => ['type' => 'application_opens', 'label_en' => 'Scholarship applications open', 'label_ar' => 'فتح باب التقديم للمنحة', 'due_on' => '2027-03-31', 'is_estimated' => true, 'note' => 'Page says "end of March 2027".'],
                    'offer' => ['type' => 'offer_required', 'label_en' => 'Hold a course offer (conditional or unconditional)', 'label_ar' => 'الحصول على قبول في البرنامج (مشروط أو غير مشروط)', 'due_on' => '2027-05-18', 'due_time' => '13:00', 'timezone' => 'Europe/London', 'note' => 'Offer needed before the scholarship deadline. The page says processing an offer can take up to four weeks.'],
                    'apply' => ['type' => 'application', 'label_en' => 'Scholarship application deadline', 'label_ar' => 'آخر موعد لتقديم طلب المنحة', 'due_on' => '2027-05-18', 'due_time' => '13:00', 'timezone' => 'Europe/London', 'depends_on' => 'offer'],
                    'results' => ['type' => 'results', 'label_en' => 'Decisions announced', 'label_ar' => 'إعلان النتائج', 'due_on' => '2027-06-30', 'is_estimated' => true, 'note' => 'Page says "before the end of June 2027".', 'depends_on' => 'apply'],
                    'unconditional' => ['type' => 'other', 'label_en' => 'Offer must be unconditional', 'label_ar' => 'يجب أن يصبح القبول غير مشروط', 'due_on' => '2027-08-02', 'depends_on' => 'apply'],
                ],
            ],
            [
                'title_en' => 'STEPS: St Andrews Education for Palestinian Students',
                'title_ar' => 'STEPS: منحة سانت أندروز للطلبة الفلسطينيين',
                'provider_en' => 'STEPS and the University of St Andrews',
                'provider_ar' => 'STEPS وجامعة سانت أندروز',
                'country' => 'United Kingdom',
                'level' => 'master',
                'field' => 'All fields',
                'description_en' => 'Funds one year of master\'s study at St Andrews. Covers tuition (waived by the university for two Palestinian students each year), travel to and from St Andrews, health insurance, university accommodation and a monthly maintenance allowance. You must first be accepted onto the course, then apply for STEPS through the university\'s STEPS page.',
                'description_ar' => 'تمول سنة دراسية واحدة لدرجة الماجستير في سانت أندروز. تغطي الرسوم الدراسية (تعفي الجامعة طالبين فلسطينيين كل سنة)، والسفر من وإلى سانت أندروز، والتأمين الصحي، والسكن الجامعي، ومخصص شهري. يجب أولا قبولك في البرنامج ثم التقديم على STEPS عبر صفحة الجامعة.',
                'covers_tuition' => true,
                'covers_stipend' => true,
                'covers_housing' => true,
                'covers_flights' => true,
                'deadline' => null,
                'eligible_nationalities' => ['Palestine'],
                'nationality_rules' => 'Open to Palestinian students.',
                'language_rules' => 'Not stated on this page. Check the course requirements.',
                'source_url' => 'https://stepspalestine.org.uk/how-to-apply/',
                'last_verified_at' => '2026-12-07',
                'milestones' => [
                    'admit' => ['type' => 'offer_required', 'label_en' => 'Be accepted onto a St Andrews master\'s course', 'label_ar' => 'الحصول على قبول في برنامج ماجستير بسانت أندروز', 'due_on' => null, 'note' => 'Date not stated on this page.'],
                    'steps' => ['type' => 'scholarship_form', 'label_en' => 'STEPS scholarship application', 'label_ar' => 'طلب منحة STEPS', 'due_on' => null, 'note' => 'Page says usually mid-April each year; check the university STEPS page for the exact date.', 'depends_on' => 'admit'],
                ],
            ],
            [
                'title_en' => 'Türkiye Scholarships (Türkiye Burslari), Graduate Programme',
                'title_ar' => 'منح تركيا (Türkiye Burslari)، برنامج الدراسات العليا',
                'provider_en' => 'Government of Türkiye',
                'provider_ar' => 'الحكومة التركية',
                'country' => 'Türkiye',
                'level' => 'master',
                'field' => 'Social sciences, humanities, natural sciences, engineering (no health sciences)',
                'description_en' => 'Government scholarship with university and department placement. Covers tuition, monthly stipend (master\'s: 9,500 TL), accommodation, health insurance, a one-year Turkish language course and a flight ticket at the start and at graduation. Applications run 10 January to 20 February each year through the TBBS system. The 2027 call is not yet confirmed here, so the deadline is left empty.',
                'description_ar' => 'منحة حكومية مع توزيع على الجامعة والقسم. تغطي الرسوم الدراسية، ومخصص شهري (للماجستير 9,500 ليرة)، والسكن، والتأمين الصحي، وسنة لغة تركية، وتذكرة سفر عند البداية وعند التخرج. التقديم من 10 يناير إلى 20 فبراير كل سنة عبر نظام TBBS. لم يُؤكَّد بعد موعد دورة 2027 لذلك تُرك الموعد فارغا.',
                'covers_tuition' => true,
                'covers_stipend' => true,
                'covers_housing' => true,
                'covers_flights' => true,
                'deadline' => null,
                'min_average_percent' => 75,
                'nationality_rules' => 'International students; see the official page for the list of eligible countries.',
                'language_rules' => 'One-year Turkish language course is part of the scholarship. Minimum academic achievement for graduate candidates: 75%.',
                'source_url' => 'https://turkiyeburslari.gov.tr/fulltimeprograms',
                'last_verified_at' => '2026-12-07',
                'milestones' => [
                    'opens' => ['type' => 'application_opens', 'label_en' => 'Usual opening date (every year)', 'label_ar' => 'تاريخ الفتح المعتاد (كل سنة)', 'due_on' => '2027-01-10', 'is_estimated' => true, 'note' => 'The page gives 10 January to 20 February as the yearly window. The 2027 call is not confirmed.'],
                    'apply' => ['type' => 'application', 'label_en' => 'Usual closing date (every year)', 'label_ar' => 'تاريخ الإغلاق المعتاد (كل سنة)', 'due_on' => '2027-02-20', 'is_estimated' => true, 'depends_on' => 'opens'],
                ],
            ],
            [
                'title_en' => 'Stipendium Hungaricum',
                'title_ar' => 'منحة Stipendium Hungaricum (هنغاريا)',
                'provider_en' => 'Government of Hungary',
                'provider_ar' => 'الحكومة الهنغارية',
                'country' => 'Hungary',
                'level' => 'master',
                'field' => 'All higher education fields',
                'description_en' => 'Hungarian government scholarship for bachelor\'s, master\'s and doctoral study. The site says tuition fees are covered and accommodation costs are supported. Applications for 2027/28 "will open soon" and 2026/27 is closed. Stipend details are not on the main page, so they are not listed here.',
                'description_ar' => 'منحة الحكومة الهنغارية للبكالوريوس والماجستير والدكتوراه. يذكر الموقع أن الرسوم الدراسية مغطاة وأن تكاليف السكن مدعومة. التقديم لعام 2027/28 "سيُفتح قريبا" وعام 2026/27 مغلق. تفاصيل المخصص الشهري غير مذكورة في الصفحة الرئيسية لذلك لم تُدرج.',
                'covers_tuition' => true,
                'covers_stipend' => null,
                'covers_housing' => true,
                'covers_flights' => null,
                'deadline' => null,
                'nationality_rules' => 'Applications for Palestinians go through the Palestinian Ministry of Education (see the official site for the call).',
                'language_rules' => 'Many programmes are taught in English; check the call for applications.',
                'source_url' => 'https://stipendiumhungaricum.hu/',
                'last_verified_at' => '2026-12-07',
                'milestones' => [
                    'apply' => ['type' => 'application', 'label_en' => '2027/28 application', 'label_ar' => 'التقديم لعام 2027/28', 'due_on' => null, 'note' => 'Site says it will open soon. No date announced.'],
                ],
            ],
        ];
    }
}
