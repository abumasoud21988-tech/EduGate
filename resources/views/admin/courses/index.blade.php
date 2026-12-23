@extends('layouts.app')
@section('title', 'المساقات')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3 mb-6"><div><h2 class="text-lg font-extrabold dark:text-white">المساقات</h2><p class="text-xs text-slate-400 mt-1">إدارة المساقات المطروحة</p></div><div class="flex gap-2"><a class="btn btn-light" href="{{ route('admin.courses.archive') }}"><i data-lucide="archive" class="w-4 h-4"></i> الأرشيف</a><a id="exportLink" class="btn btn-light" href="{{ route('admin.courses.export', request()->only(['q','department_id','status','hours_from','hours_to','date_from','date_to','sort'])) }}"><i data-lucide="file-down" class="w-4 h-4"></i> تصدير CSV</a><a class="btn btn-primary" href="{{ route('admin.courses.create') }}"><i data-lucide="plus" class="w-4 h-4"></i> إضافة مساق</a></div></div>
{{-- التطبيق العملي 8: بحث وفلترة ديناميكية + بحث لحظي AJAX بـ Debounce --}}
<form id="courseFilters" method="GET" class="card p-4 mb-4 flex flex-wrap gap-3 items-end">
  <input name="q" value="{{ request('q') }}" placeholder="بحث بالاسم أو الرمز أو الوصف" class="field max-w-sm">
  <select name="department_id" class="field max-w-[200px]"><option value="">كل الأقسام</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name }}</option>@endforeach</select>
  <select name="status" class="field max-w-[160px]"><option value="">كل الحالات</option><option value="active" @selected(request('status') === 'active')>نشط</option><option value="inactive" @selected(request('status') === 'inactive')>غير نشط</option></select>
  <label class="text-xs text-slate-400">ساعات من<input type="number" name="hours_from" min="1" max="6" value="{{ request('hours_from') }}" class="field max-w-[90px]"></label>
  <label class="text-xs text-slate-400">إلى<input type="number" name="hours_to" min="1" max="6" value="{{ request('hours_to') }}" class="field max-w-[90px]"></label>
  <label class="text-xs text-slate-400">أُنشئ من<input type="date" name="date_from" value="{{ request('date_from') }}" class="field max-w-[170px]"></label>
  <label class="text-xs text-slate-400">إلى<input type="date" name="date_to" value="{{ request('date_to') }}" class="field max-w-[170px]"></label>
  <select name="sort" class="field max-w-[180px]">
    <option value="latest" @selected(request('sort', 'latest') === 'latest')>الأحدث أولاً</option>
    <option value="oldest" @selected(request('sort') === 'oldest')>الأقدم أولاً</option>
    <option value="name" @selected(request('sort') === 'name')>أبجدي بالاسم</option>
    <option value="code" @selected(request('sort') === 'code')>بالرمز</option>
  </select>
  <button class="btn btn-light">تصفية</button>
  <a class="btn btn-light" href="{{ route('admin.courses.index') }}">مسح الفلاتر</a>
</form>
<div id="courseResults">
  @include('admin.courses._results')
</div>
<script>
(function () {
  var form = document.getElementById('courseFilters');
  var results = document.getElementById('courseResults');
  var exportLink = document.getElementById('exportLink');
  var timer = null;
  function refresh() {
    var params = new URLSearchParams(new FormData(form));
    // إزالة الفلاتر الفارغة حتى يبقى رابط الصفحة نظيفاً وقابلاً للمشاركة
    [...params.keys()].forEach(function (k) { if (!params.get(k)) params.delete(k); });
    var url = form.action + '?' + params.toString();
    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.text(); })
      .then(function (html) {
        results.innerHTML = html;
        history.replaceState(null, '', url);
        exportLink.href = '{{ route('admin.courses.export') }}?' + params.toString();
      })
      .catch(function () { /* عند فشل AJAX يبقى زر «تصفية» يعمل بالطريقة العادية */ });
  }
  // Debounce 300ms: لا طلب مع كل حرف، بل بعد توقف الكتابة/التغيير
  form.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(refresh, 300);
  });
  form.addEventListener('submit', function (e) { e.preventDefault(); refresh(); });
})();
</script>
@endsection
