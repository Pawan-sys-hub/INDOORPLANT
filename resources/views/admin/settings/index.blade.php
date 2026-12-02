@extends('layouts.admin')
@section('title', 'Settings')
@section('page-title', 'Store Settings')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
            @csrf

            {{-- HERO BANNER --}}
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-image me-1 text-success"></i>Hero Banner</h6>
                    @if($settings['hero_banner_image'])
                    <div class="mb-3">
                        <img src="{{ asset('storage/' . $settings['hero_banner_image']) }}" class="img-fluid rounded-3" style="max-height:180px;object-fit:cover;width:100%" alt="Hero Banner">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_banner" value="1" id="removeBanner">
                            <label class="form-check-label small text-danger" for="removeBanner">Remove banner (use default green background)</label>
                        </div>
                    </div>
                    @else
                    <div class="border-2 border-dashed rounded-3 text-center py-4 mb-3 text-muted" style="border:2px dashed #ccc">
                        <i class="bi bi-image display-5 d-block mb-2 text-muted"></i>
                        <p class="mb-0 small">No banner image set</p>
                    </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Upload New Banner</label>
                        <input type="file" name="hero_banner" class="form-control @error('hero_banner') is-invalid @enderror" accept="image/*">
                        @error('hero_banner') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">JPG, PNG or WebP. Max 4 MB. Recommended: 1600×600 px.</div>
                    </div>
                </div>
            </div>

            {{-- HERO TEXT --}}
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-type me-1 text-success"></i>Hero Text</h6>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Headline</label>
                        <input type="text" name="hero_headline" class="form-control @error('hero_headline') is-invalid @enderror"
                               value="{{ old('hero_headline', $settings['hero_headline']) }}" placeholder="Bring the Outdoors In">
                        @error('hero_headline') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Sub-text</label>
                        <textarea name="hero_subtext" class="form-control @error('hero_subtext') is-invalid @enderror" rows="2"
                                  placeholder="Discover our hand-curated collection...">{{ old('hero_subtext', $settings['hero_subtext']) }}</textarea>
                        @error('hero_subtext') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            {{-- DISCOUNT --}}
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-tag me-1 text-success"></i>Global Discount</h6>
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Discount Percent (%)</label>
                            <div class="input-group">
                                <input type="number" name="store_discount_percent" class="form-control @error('store_discount_percent') is-invalid @enderror"
                                       value="{{ old('store_discount_percent', $settings['store_discount_percent']) }}"
                                       min="0" max="90">
                                <span class="input-group-text">%</span>
                            </div>
                            @error('store_discount_percent') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-8">
                            <div class="alert alert-info mb-0 small mt-3 mt-md-4">
                                <i class="bi bi-info-circle me-1"></i>
                                Set to <strong>0</strong> to disable global discount. This applies storewide to all products.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ANNOUNCEMENT --}}
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-megaphone me-1 text-success"></i>Announcement Bar</h6>
                    <input type="text" name="announcement" class="form-control" maxlength="200"
                           value="{{ old('announcement', $settings['announcement']) }}" placeholder="e.g. Dashain sale — free pot with every order above Rs. 1500!">
                    <div class="form-text">Shown at the very top of every store page. Leave empty to hide.</div>
                </div>
            </div>

            {{-- AI ASSISTANT --}}
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0"><i class="bi bi-robot me-1 text-success"></i>AI Assistant Knowledge</h6>
                        @if($aiEnabled)
                            <span class="badge bg-success"><i class="bi bi-lightning-charge"></i> LLM connected ({{ config('services.ai.model') }})</span>
                        @else
                            <span class="badge bg-secondary">Offline mode</span>
                        @endif
                    </div>
                    <textarea name="ai_store_info" class="form-control font-monospace small" rows="8">{{ old('ai_store_info', $settings['ai_store_info']) }}</textarea>
                    <div class="form-text">
                        Facts the chatbot uses to answer questions about delivery, payment, returns, etc. Keep it accurate. It will not invent policies.
                        @unless($aiEnabled)
                        <br>To enable the free LLM: set <code>AI_API_KEY</code> in <code>.env</code> (free key at console.groq.com or aistudio.google.com), then run <code>php artisan config:clear</code>.
                        @endunless
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-success px-5">
                    <i class="bi bi-floppy me-1"></i>Save Settings
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
