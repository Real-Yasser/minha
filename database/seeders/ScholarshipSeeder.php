<?php

namespace Database\Seeders;

use App\Models\Scholarship;
use Illuminate\Database\Seeder;

/**
 * Hand-entered scholarships. Each entry was read on its official page on the
 * date in last_verified_at. Only facts stated on the source page are recorded;
 * anything the page does not say is left empty rather than guessed.
 */
class ScholarshipSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->entries() as $entry) {
            $s = Scholarship::firstOrNew(['source_url' => $entry['source_url']]);
            $s->fill($entry);
            $s->status = Scholarship::STATUS_APPROVED;
            $s->save();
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
                'covers_flights' => false,
                'deadline' => '2027-05-18',
                'nationality_rules' => 'National of and currently residing in Gaza; self-funding and overseas fee status; no qualification equal to or higher than a master\'s; has not previously studied outside Gaza.',
                'language_rules' => 'Not stated on the scholarship page. Follow the course English requirements. Applications open end of March 2027; deadline 1pm UK time.',
                'source_url' => 'https://sheffield.ac.uk/international/fees-and-funding/scholarships/postgraduate/gaza',
                'last_verified_at' => '2026-12-07',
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
                'nationality_rules' => 'Open to Palestinian students.',
                'language_rules' => 'Not stated on this page. Check the course requirements.',
                'source_url' => 'https://stepspalestine.org.uk/how-to-apply/',
                'last_verified_at' => '2026-12-07',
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
                'nationality_rules' => 'International students; see the official page for the list of eligible countries.',
                'language_rules' => 'One-year Turkish language course is part of the scholarship. Minimum academic achievement for graduate candidates: 75%.',
                'source_url' => 'https://turkiyeburslari.gov.tr/fulltimeprograms',
                'last_verified_at' => '2026-12-07',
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
                'covers_stipend' => false,
                'covers_housing' => true,
                'covers_flights' => false,
                'deadline' => null,
                'nationality_rules' => 'Applications for Palestinians go through the Palestinian Ministry of Education (see the official site for the call).',
                'language_rules' => 'Many programmes are taught in English; check the call for applications.',
                'source_url' => 'https://stipendiumhungaricum.hu/',
                'last_verified_at' => '2026-12-07',
            ],
        ];
    }
}
