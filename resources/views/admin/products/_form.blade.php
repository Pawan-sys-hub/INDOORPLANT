{{-- Shared product form partial for create/edit --}}
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label fw-semibold">Product Name *</label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $product->name ?? '') }}" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Category *</label>
        <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">Select…</option>
            @foreach($categories as $cat)
            <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id ?? '') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Price (NPR) *</label>
        <input type="number" name="price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $product->price ?? '') }}" required min="0" step="0.01">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Discount Price</label>
        <input type="number" name="discount_price" class="form-control" value="{{ old('discount_price', $product->discount_price ?? '') }}" min="0" step="0.01">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Stock Quantity *</label>
        <input type="number" name="stock_quantity" class="form-control" value="{{ old('stock_quantity', $product->stock_quantity ?? 0) }}" required min="0">
    </div>
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <label class="form-label fw-semibold mb-0" for="descriptionField">Description</label>
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill" id="aiDescribeBtn">
                <i class="bi bi-stars me-1"></i>Write with AI
            </button>
        </div>
        <textarea name="description" id="descriptionField" class="form-control" rows="4">{{ old('description', $product->description ?? '') }}</textarea>
        <div class="form-text" id="aiDescribeHint">Fill in the name and care fields, then let AI draft the description. You can edit it afterwards.</div>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Light Requirements</label>
        <input type="text" name="light" class="form-control" value="{{ old('light', $product->light ?? '') }}" placeholder="e.g. Bright Indirect">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Watering</label>
        <input type="text" name="water" class="form-control" value="{{ old('water', $product->water ?? '') }}" placeholder="e.g. Weekly">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Difficulty</label>
        <input type="text" name="difficulty" class="form-control" value="{{ old('difficulty', $product->difficulty ?? '') }}" placeholder="e.g. Easy">
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">Status *</label>
        <select name="status" class="form-select" required>
            <option value="active" {{ old('status', $product->status ?? 'active') === 'active' ? 'selected' : '' }}>Active</option>
            <option value="inactive" {{ old('status', $product->status ?? '') === 'inactive' ? 'selected' : '' }}>Inactive</option>
        </select>
    </div>
    <div class="col-md-6 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="is_featured" id="isFeatured" value="1" {{ old('is_featured', $product->is_featured ?? false) ? 'checked' : '' }}>
            <label class="form-check-label fw-semibold" for="isFeatured">⭐ Featured Product</label>
        </div>
    </div>
    <div class="col-12">
        <label class="form-label fw-semibold">Product Image</label>
        @isset($product)
        @if($product->image_path)
        <div class="mb-2">
            <img src="{{ $product->image_url }}" style="height:80px;border-radius:8px;object-fit:cover" alt="Current">
            <span class="text-muted small ms-2">Current image</span>
        </div>
        @endif
        @endisset
        <input type="file" name="image" class="form-control @error('image') is-invalid @enderror" accept="image/jpg,image/jpeg,image/png,image/webp">
        <div class="form-text">Max 2MB · JPG, PNG, WebP only</div>
        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

@push('form-scripts')
<script>
document.getElementById('aiDescribeBtn')?.addEventListener('click', async (e) => {
    const btn = e.currentTarget, form = btn.closest('form'), hint = document.getElementById('aiDescribeHint');
    const name = form.querySelector('[name=name]').value.trim();
    if (!name) { hint.textContent = 'Please enter the product name first.'; hint.classList.add('text-danger'); return; }
    const cat = form.querySelector('[name=category_id]');
    btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Writing…';
    try {
        const res = await fetch(@json(route('admin.ai.description')), {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())},
            body: JSON.stringify({
                name, category: cat.selectedIndex > 0 ? cat.options[cat.selectedIndex].text : null,
                light: form.querySelector('[name=light]').value, water: form.querySelector('[name=water]').value,
                difficulty: form.querySelector('[name=difficulty]').value,
            }),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Request failed');
        document.getElementById('descriptionField').value = data.description;
        hint.classList.remove('text-danger');
        hint.textContent = data.source === 'llm' ? '✨ Drafted by AI. Review and edit before saving.' : 'Drafted from a template (AI offline: add AI_API_KEY in .env for richer text).';
    } catch (err) {
        hint.textContent = 'Could not generate: ' + err.message; hint.classList.add('text-danger');
    } finally {
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-stars me-1"></i>Write with AI';
    }
});
</script>
@endpush
