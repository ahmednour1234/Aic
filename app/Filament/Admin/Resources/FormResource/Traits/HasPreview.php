<?php
namespace App\Filament\Admin\Resources\FormResource\Traits;
trait HasPreview
{
    public function showPreview()
    {
        $this->showPreviewModal = true;
    }
    public function closePreviewModal()
    {
        $this->showPreviewModal = false;
    }
    public function previewForm()
    {
        $this->showPreviewModal = true;
    }
}
