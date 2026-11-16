<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class CategoryManager extends Component
{
    public $categoryId;
    public $name = '';
    public $icon = '';
    public $is_active = true;
    public $isOpen = false;

    public function create(): void
    {
        $this->resetForm();
        $this->isOpen = true;
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->categoryId = $category->id;
        $this->name = $category->name;
        $this->icon = $category->icon ?? '';
        $this->is_active = $category->is_active;
        $this->isOpen = true;
    }

    public function save(): void
    {
        $this->validate([
            'name' => [
                'required',
                'string',
                'min:2',
                'max:100',
                Rule::unique('categories', 'name')->ignore($this->categoryId),
            ],
            'icon' => ['nullable', 'string', 'max:50'],
            'is_active' => ['required', 'boolean'],
        ]);

        $category = $this->categoryId ? Category::findOrFail($this->categoryId) : new Category();
        $category->fill([
            'name' => $this->name,
            'icon' => $this->icon ?: null,
            'is_active' => $this->is_active,
        ]);

        if (!$category->exists) {
            $baseSlug = Str::slug($this->name);
            $tenantId = auth()->user()->tenant_id ?? 'platform';
            $category->slug = "{$baseSlug}-{$tenantId}";
        }

        $category->save();
        $this->isOpen = false;
        $this->resetForm();
        session()->flash('message', 'Category saved.');
    }

    public function delete(int $id): void
    {
        $category = Category::findOrFail($id);

        if ($category->products()->exists()) {
            $category->update(['is_active' => false]);
            session()->flash('message', 'Category contains products and was archived instead of deleted.');
            return;
        }

        $category->delete();
        session()->flash('message', 'Category deleted.');
    }

    private function resetForm(): void
    {
        $this->reset(['categoryId', 'name', 'icon', 'isOpen']);
        $this->is_active = true;
    }

    public function render()
    {
        return view('livewire.admin.category-manager', [
            'categories' => Category::withCount('products')->orderBy('name')->get(),
        ])->layout('components.admin-layout', ['header' => 'Product Categories']);
    }
}
