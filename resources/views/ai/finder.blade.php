@extends('layouts.app')
@section('title', 'AI Plant Finder')
@section('meta_description', 'Answer 5 quick questions and our AI recommends the indoor plants that will thrive in your home.')

@section('styles')
.quiz-step { display: none; } .quiz-step.active { display: block; animation: fadeUp .35s ease both; }
.opt { display: block; cursor: pointer; height: 100%; }
.opt input { position: absolute; opacity: 0; }
.opt .box { border: 2px solid #e3ebe3; border-radius: 18px; padding: 1.1rem; background: #fff; height: 100%; transition: all .15s; }
.opt:hover .box { border-color: var(--green-accent); transform: translateY(-2px); }
.opt input:checked + .box { border-color: var(--green-primary); background: var(--green-pale); box-shadow: 0 6px 20px rgba(46,125,50,.15); }
.opt input:focus-visible + .box { outline: 3px solid rgba(46,125,50,.45); }
.opt .emoji { font-size: 2rem; }
.match-ring { width: 58px; height: 58px; border-radius: 50%; display: grid; place-items: center; font-weight: 800; font-size: .95rem; color: var(--green-dark);
  background: conic-gradient(var(--green-primary) calc(var(--p) * 1%), #e8efe8 0); position: relative; flex-shrink: 0; }
.match-ring::before { content: ''; position: absolute; inset: 6px; background: #fff; border-radius: 50%; }
.match-ring span { position: relative; }
@endsection

@section('content')
<div class="container py-5" style="max-width:980px">
    <div class="text-center mb-4">
        <span class="ai-chip mb-2"><i class="bi bi-stars"></i> AI PLANT FINDER</span>
        <h1 class="section-title display-6">Find Your Perfect Plant</h1>
        <p class="text-muted mx-auto" style="max-width:520px">Five quick questions. We'll score every plant in our catalog against your home and habits.</p>
    </div>

    <form id="quiz" class="card border-0 shadow-sm rounded-4 p-4 p-md-5" novalidate>
        <div class="progress mb-4" style="height:6px" role="progressbar" aria-label="Quiz progress">
            <div class="progress-bar bg-success" id="quizProgress" style="width:0%"></div>
        </div>

        @foreach($questions as $key => [$question, $options])
        <fieldset class="quiz-step {{ $loop->first ? 'active' : '' }}" data-step="{{ $loop->index }}">
            <legend class="h4 fw-bold mb-1">{{ $question }}</legend>
            <p class="text-muted small mb-4">Question {{ $loop->iteration }} of {{ count($questions) + 1 }}</p>
            <div class="row g-3">
                @foreach($options as $value => [$emoji, $label, $hint])
                <div class="col-6 col-md-{{ count($options) === 4 ? 3 : (count($options) === 2 ? 6 : 4) }}">
                    <label class="opt">
                        <input type="radio" name="{{ $key }}" value="{{ $value }}" required>
                        <div class="box text-center">
                            <div class="emoji" aria-hidden="true">{{ $emoji }}</div>
                            <div class="fw-semibold">{{ $label }}</div>
                            <div class="small text-muted">{{ $hint }}</div>
                        </div>
                    </label>
                </div>
                @endforeach
            </div>
        </fieldset>
        @endforeach

        <fieldset class="quiz-step" data-step="{{ count($questions) }}">
            <legend class="h4 fw-bold mb-1">What's your budget?</legend>
            <p class="text-muted small mb-4">Question {{ count($questions) + 1 }} of {{ count($questions) + 1 }} · optional</p>
            <div class="row g-3">
                @foreach(['' => ['💸', 'No limit'], 500 => ['🪙', 'Up to Rs. 500'], 800 => ['💵', 'Up to Rs. 800'], 1500 => ['💰', 'Up to Rs. 1,500']] as $v => [$e, $l])
                <div class="col-6 col-md-3">
                    <label class="opt">
                        <input type="radio" name="budget" value="{{ $v }}" @checked($v === '')>
                        <div class="box text-center"><div class="emoji" aria-hidden="true">{{ $e }}</div><div class="fw-semibold">{{ $l }}</div></div>
                    </label>
                </div>
                @endforeach
            </div>
        </fieldset>

        <div class="d-flex justify-content-between mt-4">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" id="prevBtn" disabled><i class="bi bi-arrow-left"></i> Back</button>
            <button type="button" class="btn btn-green rounded-pill px-4" id="nextBtn">Next <i class="bi bi-arrow-right"></i></button>
        </div>
        <p class="text-danger small text-end mt-2 mb-0 d-none" id="pickHint">Please choose an option to continue.</p>
    </form>

    <div id="results" class="d-none mt-2" aria-live="polite">
        <div class="card border-0 rounded-4 p-4 mb-4" style="background:var(--green-pale)">
            <div class="d-flex gap-3 align-items-start">
                <div style="font-size:2rem" aria-hidden="true">🌿</div>
                <div>
                    <h2 class="h5 fw-bold mb-1">Your matches</h2>
                    <div id="summary" class="mb-0"></div>
                    <div id="sourceNote" class="small text-muted mt-2"></div>
                </div>
            </div>
        </div>
        <div class="row g-4" id="matchGrid"></div>
        <div class="text-center mt-4 d-flex gap-2 justify-content-center flex-wrap">
            <button class="btn btn-outline-green rounded-pill px-4" id="restartBtn"><i class="bi bi-arrow-counterclockwise me-1"></i>Retake quiz</button>
            <button class="btn btn-green rounded-pill px-4" id="askBtn"><i class="bi bi-chat-dots me-1"></i>Ask Leafy about these</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(() => {
    const form = document.getElementById('quiz');
    const steps = [...form.querySelectorAll('.quiz-step')];
    const prev = document.getElementById('prevBtn'), next = document.getElementById('nextBtn');
    const hint = document.getElementById('pickHint'), bar = document.getElementById('quizProgress');
    const loggedIn = @json(auth()->check());
    const cartUrl = @json(route('cart.add'));
    const loginUrl = @json(route('login'));
    form.addEventListener('submit', (e) => { e.preventDefault(); next.click(); });
    let cur = 0, lastMatches = [];

    const show = (i) => {
        steps.forEach((s, k) => s.classList.toggle('active', k === i));
        prev.disabled = i === 0;
        next.innerHTML = i === steps.length - 1 ? '<i class="bi bi-stars me-1"></i>Show my plants' : 'Next <i class="bi bi-arrow-right"></i>';
        bar.style.width = (i / steps.length * 100) + '%';
        hint.classList.add('d-none');
        steps[i].querySelector('input')?.focus({ preventScroll: true });
    };
    const answered = (i) => !!steps[i].querySelector('input:checked');

    // Auto-advance when an option is picked
    form.addEventListener('change', (e) => {
        if (e.target.type === 'radio' && cur < steps.length - 1) setTimeout(() => { cur++; show(cur); }, 220);
    });
    prev.addEventListener('click', () => { if (cur > 0) show(--cur); });
    next.addEventListener('click', async () => {
        if (!answered(cur)) { hint.classList.remove('d-none'); return; }
        if (cur < steps.length - 1) { show(++cur); return; }
        await submit();
    });

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    const submit = async () => {
        const data = Object.fromEntries(new FormData(form));
        if (!data.budget) delete data.budget;
        next.disabled = true;
        next.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Finding matches…';
        bar.style.width = '100%';
        try {
            const res = await gnPost(@json(route('ai.finder.results')), data);
            lastMatches = res.matches || [];
            document.getElementById('summary').innerHTML = gnMarkdown(res.summary || 'No plants matched. Try relaxing a preference.');
            document.getElementById('sourceNote').textContent = res.source === 'llm' ? '✨ Personalised by AI' : 'Ranked by our plant-matching engine';
            document.getElementById('matchGrid').innerHTML = lastMatches.map(m => {
                const c = m.card;
                const cart = !c.in_stock ? '' : (loggedIn
                    ? `<form method="POST" action="${cartUrl}" class="js-add-to-cart"><input type="hidden" name="_token" value="${document.querySelector('meta[name=csrf-token]').content}"><input type="hidden" name="product_id" value="${c.id}"><input type="hidden" name="quantity" value="1"><button class="btn btn-green btn-sm rounded-pill px-3" aria-label="Add ${esc(c.name)} to cart"><i class="bi bi-bag-plus"></i></button></form>`
                    : `<a href="${loginUrl}" class="btn btn-green btn-sm rounded-pill px-3" aria-label="Log in to buy"><i class="bi bi-bag-plus"></i></a>`);
                return `<div class="col-md-6 col-lg-4"><article class="card product-card h-100">
                    <div class="product-card__media" style="aspect-ratio:4/3"><a href="${c.url}"><img src="${c.image}" class="product-card__img" alt="${esc(c.name)}" loading="lazy"></a></div>
                    <div class="card-body p-3 d-flex flex-column">
                        <div class="d-flex justify-content-between gap-2 mb-2">
                            <div><h3 class="h6 mb-0"><a href="${c.url}" class="product-card__title">${esc(c.name)}</a></h3>
                            <span class="fw-bold text-success">${esc(c.price)}</span>${c.old ? ` <s class="small text-muted">${esc(c.old)}</s>` : ''}</div>
                            <div class="match-ring" style="--p:${m.match}" aria-label="${m.match}% match"><span>${m.match}%</span></div>
                        </div>
                        <ul class="list-unstyled small mb-2">${m.why.map(w => `<li><i class="bi bi-check-circle-fill text-success me-1"></i>${esc(w)}</li>`).join('')}
                        ${m.warn.map(w => `<li class="text-muted"><i class="bi bi-info-circle me-1"></i>${esc(w)}</li>`).join('')}</ul>
                        <div class="mt-auto d-flex gap-2"><a href="${c.url}" class="btn btn-outline-green btn-sm rounded-pill flex-grow-1">View plant</a>${cart}</div>
                    </div></article></div>`;
            }).join('') || '<p class="text-muted text-center">No in-stock plants match. Try different answers.</p>';
            form.classList.add('d-none');
            document.getElementById('results').classList.remove('d-none');
            document.getElementById('results').scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (err) {
            gnToast(err.message, 'error');
        } finally {
            next.disabled = false;
            show(cur);
        }
    };

    document.getElementById('restartBtn').addEventListener('click', () => {
        form.reset(); cur = 0; show(0);
        form.classList.remove('d-none');
        document.getElementById('results').classList.add('d-none');
        form.scrollIntoView({ behavior: 'smooth' });
    });
    document.getElementById('askBtn').addEventListener('click', () => {
        const names = lastMatches.slice(0, 3).map(m => m.card.name).join(', ');
        const trigger = document.createElement('button');
        trigger.dataset.ask = `The plant finder suggested ${names} for me. Which one would you pick and why?`;
        trigger.hidden = true; document.body.appendChild(trigger); trigger.click(); trigger.remove();
    });

    show(0);
})();
</script>
@endsection
