@extends('layouts.app')
@section('title', 'AI Plant Doctor')
@section('meta_description', 'Describe your plant problem or upload a photo. Get a free AI diagnosis and step-by-step treatment plan.')

@section('styles')
.drop { border: 2px dashed #c8dcc8; border-radius: 18px; padding: 1.5rem; text-align: center; background: #fbfdfb; cursor: pointer; transition: all .15s; }
.drop:hover, .drop.drag { border-color: var(--green-primary); background: var(--green-pale); }
.drop img { max-height: 220px; border-radius: 12px; }
.symptom-chip { border: 1px solid #d6e6d6; background: #fff; border-radius: 50px; padding: .3rem .8rem; font-size: .82rem; }
.symptom-chip:hover, .symptom-chip.on { background: var(--green-pale); border-color: var(--green-primary); }
.urgency-high { background: #FFEBEE; color: #C62828; } .urgency-medium { background: #FFF8E1; color: #E65100; } .urgency-low { background: #E8F5E9; color: #2E7D32; }
@endsection

@section('content')
<div class="container py-5" style="max-width:1040px">
    <div class="text-center mb-4">
        <span class="ai-chip mb-2"><i class="bi bi-heart-pulse"></i> AI PLANT DOCTOR</span>
        <h1 class="section-title display-6">What's Wrong With My Plant?</h1>
        <p class="text-muted mx-auto" style="max-width:560px">Describe the symptoms{{ $aiEnabled ? ' and/or upload a photo' : '' }}. You'll get a likely diagnosis and a step-by-step treatment plan.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <form id="doctorForm" class="card border-0 shadow-sm rounded-4 p-4" enctype="multipart/form-data">
                <label class="form-label fw-semibold" for="plant">Which plant? <span class="text-muted fw-normal">(optional)</span></label>
                <input id="plant" name="plant" class="form-control mb-3" list="plantList" maxlength="100" placeholder="e.g. Monstera, snake plant…">
                <datalist id="plantList">
                    @foreach(\App\Models\Product::active()->orderBy('name')->pluck('name') as $n)<option value="{{ $n }}">@endforeach
                </datalist>

                <label class="form-label fw-semibold" for="symptoms">What do you see?</label>
                <div class="d-flex flex-wrap gap-2 mb-2" aria-label="Common symptoms">
                    @foreach(['Yellow leaves', 'Brown crispy tips', 'Drooping / wilting', 'White cottony bugs', 'Fine webs on leaves', 'Mushy stem', 'Small flies in soil', 'Brown spots', 'Leggy, pale growth', 'Leaves falling off'] as $s)
                    <button type="button" class="symptom-chip" data-symptom="{{ $s }}">{{ $s }}</button>
                    @endforeach
                </div>
                <textarea id="symptoms" name="symptoms" class="form-control mb-3" rows="4" maxlength="1500"
                          placeholder="e.g. Lower leaves turning yellow, soil always feels wet, kept near a north window, watered every 3 days…"></textarea>

                @if($aiEnabled)
                <label class="form-label fw-semibold">Photo <span class="text-muted fw-normal">(optional, recommended)</span></label>
                <label class="drop mb-3" id="drop" for="photo">
                    <div id="dropInner"><i class="bi bi-camera fs-2 text-success d-block mb-1"></i><span class="small text-muted">Click or drop a photo of the affected leaves (max 4 MB)</span></div>
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="d-none">
                </label>
                @else
                <p class="small text-muted"><i class="bi bi-info-circle me-1"></i>Photo diagnosis turns on when the store connects a free AI model. Symptom-based diagnosis works now.</p>
                @endif

                <button class="btn btn-green btn-lg rounded-pill w-100" id="diagBtn"><i class="bi bi-heart-pulse me-2"></i>Diagnose</button>
            </form>
        </div>

        <div class="col-lg-7">
            <div id="placeholder" class="card border-0 rounded-4 p-5 text-center h-100 d-flex align-items-center justify-content-center" style="background:var(--green-pale)">
                <div style="font-size:4rem" aria-hidden="true">🩺</div>
                <p class="fw-semibold mb-1">Your diagnosis will appear here</p>
                <p class="small text-muted mb-0">Tip: mention how often you water and how much light the plant gets for a more accurate result.</p>
            </div>
            <div id="result" class="d-none" aria-live="polite"></div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(() => {
    const form = document.getElementById('doctorForm');
    const ta = document.getElementById('symptoms');
    const btn = document.getElementById('diagBtn');
    const photo = document.getElementById('photo');
    const drop = document.getElementById('drop');
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    document.querySelectorAll('[data-symptom]').forEach(chip => chip.addEventListener('click', () => {
        chip.classList.toggle('on');
        const s = chip.dataset.symptom.toLowerCase();
        const parts = ta.value.split(',').map(x => x.trim()).filter(Boolean);
        ta.value = (chip.classList.contains('on') ? [...parts, s] : parts.filter(p => p.toLowerCase() !== s)).join(', ');
    }));

    if (photo && drop) {
        const preview = (file) => {
            if (!file) return;
            if (file.size > 4 * 1024 * 1024) { gnToast('Photo must be under 4 MB', 'error'); photo.value = ''; return; }
            const url = URL.createObjectURL(file);
            document.getElementById('dropInner').innerHTML = `<img src="${url}" alt="Selected plant photo" class="img-fluid mb-2"><div class="small text-muted">${esc(file.name)} · click to change</div>`;
        };
        photo.addEventListener('change', () => preview(photo.files[0]));
        ['dragover', 'dragenter'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('drag'); }));
        ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('drag'); }));
        drop.addEventListener('drop', e => { if (e.dataTransfer.files[0]) { photo.files = e.dataTransfer.files; preview(photo.files[0]); } });
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!ta.value.trim() && !(photo && photo.files.length)) { gnToast('Describe the symptoms or add a photo first.', 'error'); ta.focus(); return; }
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Examining your plant…';
        try {
            const res = await gnPost(@json(route('ai.doctor.diagnose')), new FormData(form));
            const d = res.diagnosis;
            const urg = { high: 'Act today', medium: 'Treat this week', low: 'Not urgent' }[d.urgency] || '';
            const plantName = document.getElementById('plant').value.trim();
            document.getElementById('placeholder').classList.add('d-none');
            const out = document.getElementById('result');
            out.innerHTML = `
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-3">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <h2 class="h5 fw-bold mb-0">Diagnosis${plantName ? ': ' + esc(plantName) : ''}</h2>
                        <span class="badge rounded-pill urgency-${esc(d.urgency)} px-3 py-2">${urg}</span>
                    </div>
                    <div class="mb-2">${gnMarkdown(d.summary)}</div>
                    ${d.issues.length ? '<div class="mt-2">' + d.issues.map(i => `
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small fw-semibold"><span>${esc(i.name)}</span><span>${i.confidence}%</span></div>
                            <div class="progress" style="height:6px" role="progressbar" aria-label="${esc(i.name)} likelihood" aria-valuenow="${i.confidence}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width:${i.confidence}%"></div></div>
                            ${i.why ? `<div class="small text-muted mt-1">${esc(i.why)}</div>` : ''}
                        </div>`).join('') + '</div>' : ''}
                </div>
                <div class="row g-3">
                    <div class="col-md-7"><div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                        <h3 class="h6 fw-bold"><i class="bi bi-bandaid text-success me-1"></i>Treatment plan</h3>
                        <ol class="small mb-0 ps-3">${d.treatment.map(t => `<li class="mb-1">${esc(t)}</li>`).join('')}</ol>
                    </div></div>
                    <div class="col-md-5"><div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                        <h3 class="h6 fw-bold"><i class="bi bi-shield-check text-success me-1"></i>Prevention</h3>
                        <ul class="small mb-0 ps-3">${d.prevention.map(t => `<li class="mb-1">${esc(t)}</li>`).join('')}</ul>
                    </div></div>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                    <button class="btn btn-outline-green btn-sm rounded-pill" data-ask="${esc('My ' + (plantName || 'plant') + ' has: ' + ta.value.slice(0, 300) + '. Diagnosis said ' + (d.issues[0]?.name || 'unclear') + '. What else should I check?')}"><i class="bi bi-chat-dots me-1"></i>Follow up with Leafy</button>
                    <a href="{{ route('products.index', ['difficulty' => 'Very Easy']) }}" class="btn btn-link btn-sm text-success">Browse hard-to-kill plants →</a>
                    <span class="small text-muted ms-auto">${res.source === 'llm' ? '✨ AI diagnosis' + (d.photo_used ? ' · photo analysed' : '') : 'Rule-based diagnosis'} · not a substitute for an expert</span>
                </div>`;
            out.classList.remove('d-none');
            if (window.innerWidth < 992) out.scrollIntoView({ behavior: 'smooth' });
        } catch (err) {
            gnToast(err.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-heart-pulse me-2"></i>Diagnose';
        }
    });
})();
</script>
@endsection
