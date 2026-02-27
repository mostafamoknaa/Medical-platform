<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MedicalHomeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Health Tips
        \App\Models\HealthTip::create([
            'title_ar' => 'حافظ على صحتك',
            'title_en' => 'Maintain your health',
            'content_ar' => 'تذكر شرب 8 أكواب من الماء يومياً والمشي لمدة 30 دقيقة للحفاظ على صحة جيدة',
            'content_en' => 'Remember to drink 8 glasses of water daily and walk for 30 minutes to maintain good health',
            'color' => '#10b981', // Emerald green from screenshot
        ]);

        // 2. Sample Services (matching screenshots)
        $specialty = \App\Models\Specialty::first(); // Assumes specialties exist
        if (!$specialty) {
            $dept = \App\Models\Department::create(['name_ar' => 'عام', 'name_en' => 'General']);
            $specialty = \App\Models\Specialty::create([
                'department_id' => $dept->id,
                'name_ar' => 'عام',
                'name_en' => 'General'
            ]);
        }

        \App\Models\Service::create([
            'specialty_id' => $specialty->id,
            'name_ar' => 'استشارة قلبية',
            'name_en' => 'Cardiac Consultation',
            'description_ar' => 'خدمة الاستشارة الفورية عبر الإنترنت تتيح لك التواصل السريع مع طبيب مختص من أي مكان، للحصول على تقييم مبدئي، نصائح طبية، ومتابعة حالتك الصحية بكل سهولة وأمان.',
            'description_en' => 'Instant online consultation service allows you to quickly connect with a specialist doctor from anywhere to get a preliminary assessment, medical advice, and follow up on your health status with ease and safety.',
            'base_price' => 150.0,
            'duration' => '30 - 45 دقيقة',
            'notes' => [
                'يرجى الاستعداد قبل موعد الجلسة بـ 5 دقائق',
                'تأكد من توفر اتصال انترنت جيد للاستشارة عن بعد',
                'يمكنك رفع أي تقارير أو تحاليل طبية سابقة',
                'الإلغاء متاح حتى 24 ساعة قبل الموعد'
            ],
            'includes' => [
                'استشارة مع طبيب متخصص',
                'تقرير طبي مفصل',
                'وصفة طبية إلكترونية (إذا لزم)',
                'متابعة لمدة 24 ساعة بعد الجلسة'
            ],
            'icon' => 'heart-pulse'
        ]);

        \App\Models\Service::create([
            'specialty_id' => $specialty->id,
            'name_ar' => 'تغذية علاجية منزلية',
            'name_en' => 'Home Nutritional Therapy',
            'base_price' => 200.0,
            'duration' => '60 دقيقة',
            'icon' => 'utensils'
        ]);

        \App\Models\Service::create([
            'specialty_id' => $specialty->id,
            'name_ar' => 'علاج طبيعي منزلي',
            'name_en' => 'Home Physical Therapy',
            'base_price' => 250.0,
            'duration' => '45 دقيقة',
            'icon' => 'user-md'
        ]);
    }
}
