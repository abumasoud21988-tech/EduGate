@extends('layouts.app')
@section('title', $college->exists ? 'تعديل كلية' : 'إضافة كلية')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">{{ $college->exists ? 'تعديل كلية' : 'إضافة كلية' }}</h2><p class="text-xs text-slate-400 mt-1">بيانات الكلية الأكاديمية</p></div></div>
<form method="POST" action="{{ $college->exists ? route('admin.colleges.update', $college) : route('admin.colleges.store') }}" class="card p-5 max-w-2xl space-y-4">
@csrf @if($college->exists) @method('PUT') @endif
<div><label>الاسم</label><input name="name" value="{{ old('name', $college->name) }}" class="field" required></div>
<div><label>الرمز</label><input name="code" value="{{ old('code', $college->code) }}" class="field" required></div>
<div><label>الوصف</label><textarea name="description" class="field" rows="3">{{ old('description', $college->description) }}</textarea></div>
<div><label>الحالة</label><select name="status" class="field"><option value="active" {{ $college->status==='active'?'selected':'' }}>مفعّلة</option><option value="inactive" {{ $college->status==='inactive'?'selected':'' }}>غير مفعّلة</option></select></div>
<div><label>تاريخ انتهاء الاشتراك</label><input type="date" name="subscription_ends_at" value="{{ old('subscription_ends_at', $college->subscription_ends_at ? $college->subscription_ends_at->format('Y-m-d') : '') }}" class="field"><p class="text-xs text-slate-400 mt-1">اتركه فارغاً لاشتراك بلا انتهاء. عند انتهاء التاريخ يُحجب مستخدمو الكلية عن المنصة حتى يجدّد الأدمن التاريخ.</p></div>
<div><label>سعر الساعة (بالشيكل)</label><input type="number" step="0.01" min="0" name="price_per_hour" value="{{ old('price_per_hour', $college->price_per_hour) }}" class="field" placeholder="اتركه فارغاً إن لم يُحدد"><p class="text-xs text-slate-400 mt-1">سعر ساعة المساق الخاص بهذه الكلية — تُحسب منه رسوم الطالب تلقائياً (عدد الساعات × سعر الساعة).</p></div>
<button class="btn btn-primary">حفظ</button>
</form>
@endsection
