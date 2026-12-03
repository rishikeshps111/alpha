<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        DB::transaction(function () {
            $category=DB::table('banner_categories')->where('slug','expert_certificate_4_7_days')->first();
            if (!$category) return;
            foreach (['category.display'=>$category->name,'expert_certificate_4_7_days.template'=>'4–7 Days Expert Certificate'] as $group=>$value) {
                DB::table('banner_option_names')->updateOrInsert(['group_key'=>$group,'option_value'=>$value],['display_name'=>'7 Days Expert Certificate','created_at'=>now(),'updated_at'=>now()]);
            }
        });
    }
    public function down(): void { throw new RuntimeException('Preserve renamed captions; restore scoped backup if required.'); }
};
