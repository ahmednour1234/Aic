<?php
namespace App\Filament\Admin\Resources\FormResource\Traits;
trait HasWeights
{
    public function getTotalWeight()
    {
        $total = 0;
        foreach ($this->sections as $section) {
            $total += $section['weight'] ?? 0;
        }
        return $total;
    }
    public function getTotalSectionWeightProperty()
    {
        return $this->getTotalWeight();
    }
    public function getSectionWeight($sectionIndex)
    {
        return $this->sections[$sectionIndex]['weight'] ?? 0;
    }
    public function getSubsectionWeight($sectionIndex, $subsectionIndex)
    {
        return $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['weight'] ?? 0;
    }
    public function getSubsectionTotalWeight($sectionIndex)
    {
        $total = 0;
        if (isset($this->sections[$sectionIndex]['subsections'])) {
            foreach ($this->sections[$sectionIndex]['subsections'] as $subsection) {
                $total += $subsection['weight'] ?? 0;
            }
        }
        return $total;
    }
    public function getSectionFieldWeightTotal($sectionIndex)
    {
        $total = 0;
        if (isset($this->sections[$sectionIndex]['fields'])) {
            foreach ($this->sections[$sectionIndex]['fields'] as $field) {
                $total += $field['weight'] ?? 0;
            }
        }
        if (isset($this->sections[$sectionIndex]['subsections'])) {
            foreach ($this->sections[$sectionIndex]['subsections'] as $subsection) {
                if (isset($subsection['fields'])) {
                    foreach ($subsection['fields'] as $field) {
                        $total += $field['weight'] ?? 0;
                    }
                }
            }
        }
        return $total;
    }
    public function getSectionScore($sectionIndex)
    {
        return 100;
    }
    public function getSubsectionScore($sectionIndex, $subsectionIndex)
    {
        return 100;
    }
    public function getSectionFieldDeduction($sectionIndex)
    {
        $total = 0;
        if (isset($this->sections[$sectionIndex]['fields'])) {
            foreach ($this->sections[$sectionIndex]['fields'] as $field) {
                $total += $field['deduction'] ?? 0;
            }
        }
        return $total;
    }
    public function getFieldWeight($sectionIndex)
    {
        $sectionWeight = $this->getSectionWeight($sectionIndex);
        $fieldCount = count($this->sections[$sectionIndex]['fields'] ?? []);
        return $fieldCount > 0 ? $sectionWeight / $fieldCount : 0;
    }
    public function redistributeAllFieldWeights()
    {
        foreach ($this->sections as $sectionIndex => $section) {
            if (!empty($section['fields'])) {
                $this->redistributeFieldWeights($sectionIndex, null);
            }
            if (!empty($section['subsections'])) {
                foreach ($section['subsections'] as $subsectionIndex => $subsection) {
                    if (!empty($subsection['fields'])) {
                        $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
                    }
                }
            }
        }
    }
    public function redistributeAllWeights()
    {
        foreach ($this->sections as $sectionIndex => $section) {
            if (!empty($section['subsections'])) {
                $this->distributeSubsectionWeights($sectionIndex);
            }
        }
        $this->redistributeAllFieldWeights();
    }
    public function redistributeFieldWeights($sectionIndex, $subsectionIndex = null)
    {
        $this->calculateFieldWeight($sectionIndex, $subsectionIndex);
    }
    protected function distributePrecisely($totalWeight, $count)
    {
        if ($count === 0) {
            return [];
        }
        $baseWeight = $totalWeight / $count;
        $weights = array_fill(0, $count, floor($baseWeight));
        $remainder = $totalWeight - (floor($baseWeight) * $count);
        for ($i = 0; $i < $remainder; $i++) {
            $weights[$i]++;
        }
        return $weights;
    }
    protected function getUniqueDeductions($fields)
    {
        $deductions = [];
        foreach ($fields as $field) {
            $deduction = $field['deduction'] ?? 0;
            if (!in_array($deduction, $deductions)) {
                $deductions[] = $deduction;
            }
        }
        return $deductions;
    }
    public function getFormWeight($sectionIndex)
    {
        $sectionWeight = $this->getSectionWeight($sectionIndex);
        $fieldCount = count($this->sections[$sectionIndex]['fields'] ?? []);
        return $fieldCount > 0 ? $sectionWeight / $fieldCount : 0;
    }
    public function updateSectionWeight($sectionIndex, $newWeight)
    {
        $oldWeight = $this->sections[$sectionIndex]['weight'] ?? 0;
        $this->sections[$sectionIndex]['weight'] = $newWeight;
        if (!($this->sections[$sectionIndex]['weight_manually_set'] ?? false)) {
            $this->sections[$sectionIndex]['weight_manually_set'] = true;
        }
        $totalWeight = 100;
        $otherSections = [];
        $otherTotalWeight = 0;
        foreach ($this->sections as $index => $section) {
            if ($index !== $sectionIndex && !($section['weight_manually_set'] ?? false)) {
                $otherSections[] = $index;
                $otherTotalWeight += $section['weight'] ?? 0;
            }
        }
        if (count($otherSections) > 0 && $otherTotalWeight > 0) {
            $remainingWeight = $totalWeight - $newWeight;
            foreach ($this->sections as $index => $section) {
                if ($index !== $sectionIndex) {
                    $manuallySetSections = 0;
                    $manualWeight = 0;
                    foreach ($this->sections as $idx => $sec) {
                        if ($idx !== $sectionIndex && ($sec['weight_manually_set'] ?? false)) {
                            $manuallySetSections++;
                            $manualWeight += $sec['weight'] ?? 0;
                        }
                    }
                }
            }
            if (count($otherSections) > 0) {
                $remainingForAuto = $remainingWeight - $manualWeight;
                foreach ($this->sections as $index => &$section) {
                    if (in_array($index, $otherSections)) {
                        if ($otherTotalWeight > 0) {
                            $section['weight'] = ($section['weight'] / $otherTotalWeight) * $remainingForAuto;
                        } else {
                            $section['weight'] = $remainingForAuto / count($otherSections);
                        }
                    }
                }
                unset($section); // Break the reference to prevent affecting subsequent operations
            }
        }
        $this->redistributeFieldWeights($sectionIndex, null);
        if (isset($this->sections[$sectionIndex]['subsections'])) {
            foreach ($this->sections[$sectionIndex]['subsections'] as $subsectionIndex => $subsection) {
                $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
            }
        }
    }
    protected function calculateFieldWeight($sectionIndex, $subsectionIndex = null)
    {
        if ($subsectionIndex !== null) {
            $fields = &$this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'];
            $sectionWeight = $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['weight'] ?? 0;
        } else {
            $fields = &$this->sections[$sectionIndex]['fields'];
            $sectionWeight = $this->sections[$sectionIndex]['weight'] ?? 0;
        }
        $totalScore = 0;
        foreach ($fields as $field) {
            if (!$this->isDividerField($field['type'] ?? 'text')) {
                $totalScore += $field['score'] ?? 1;
            }
        }
        if ($totalScore > 0) {
            foreach ($fields as &$field) {
                if (!$this->isDividerField($field['type'] ?? 'text')) {
                    if ($field['is_weight_manual'] ?? false) {
                        $field['weight'] = $field['weight'] ?? 0;
                    } else {
                        $field['weight'] = round(($field['score'] / $totalScore) * $sectionWeight, 3);
                    }
                } else {
                    $field['weight'] = 0;
                }
            }
            unset($field); // Break the reference to prevent affecting subsequent operations
        }
    }
    protected function distributeWeightPrecisely($totalWeight, $count, $precision = 2)
    {
        return $this->distributePrecisely($totalWeight, $count);
    }
    public function distributeSectionWeights()
    {
        $sectionCount = count($this->sections);
        if ($sectionCount === 0) {
            return;
        }
        $weightPerSection = 100 / $sectionCount;
        foreach ($this->sections as $index => &$section) {
            if (!($section['weight_manually_set'] ?? false)) {
                $section['weight'] = round($weightPerSection, 2);
            }
        }
        unset($section); // Break the reference to prevent affecting subsequent operations
        $this->redistributeAllFieldWeights();
    }
    public function initializeSectionWeights()
    {
        $sectionCount = count($this->sections);
        if ($sectionCount === 0) {
            return;
        }
        if ($sectionCount === 1) {
            $this->sections[0]['weight'] = 100;
        } else {
            $this->distributeSectionWeights();
        }
    }
    public function distributeSubsectionWeights($sectionIndex)
    {
        if (!isset($this->sections[$sectionIndex]['subsections'])) {
            return;
        }
        $subsections = &$this->sections[$sectionIndex]['subsections'];
        $subsectionCount = count($subsections);
        if ($subsectionCount === 0) {
            return;
        }
        $parentWeight = $this->sections[$sectionIndex]['weight'] ?? 0;
        $weightPerSubsection = $parentWeight / $subsectionCount;
        foreach ($subsections as $index => &$subsection) {
            if (!($subsection['weight_manually_set'] ?? false)) {
                $subsection['weight'] = round($weightPerSubsection, 2);
            }
        }
        unset($subsection); // Break the reference to prevent affecting subsequent operations
        foreach ($subsections as $subsectionIndex => $subsection) {
            $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
        }
    }
    public function initializeSubsectionWeights($sectionIndex)
    {
        if (!isset($this->sections[$sectionIndex]['subsections'])) {
            return;
        }
        $subsections = &$this->sections[$sectionIndex]['subsections'];
        $subsectionCount = count($subsections);
        if ($subsectionCount === 0) {
            return;
        }
        if ($subsectionCount === 1) {
            $parentWeight = $this->sections[$sectionIndex]['weight'] ?? 0;
            $subsections[0]['weight'] = $parentWeight;
        } else {
            $this->distributeSubsectionWeights($sectionIndex);
        }
    }
    public function updateFieldScore($sectionIndex, $fieldIndex, $newScore, $subsectionIndex = null)
    {
        if ($subsectionIndex !== null) {
            $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex]['score'] = $newScore;
        } else {
            $this->sections[$sectionIndex]['fields'][$fieldIndex]['score'] = $newScore;
        }
        $this->calculateFieldWeight($sectionIndex, $subsectionIndex);
    }
    public function updateSubsectionWeight($sectionIndex, $subsectionIndex, $newWeight)
    {
        $oldWeight = $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['weight'] ?? 0;
        $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['weight_manually_set'] = true;
        $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['weight'] = $newWeight;
        $manualWeightTotal = 0;
        $manualSubsectionCount = 0;
        foreach ($this->sections[$sectionIndex]['subsections'] as $subsection) {
            if ($subsection['weight_manually_set'] ?? false) {
                $manualWeightTotal += $subsection['weight'];
                $manualSubsectionCount++;
            }
        }
        $parentWeight = $this->sections[$sectionIndex]['weight'];
        $remainingWeight = $parentWeight - $manualWeightTotal;
        $autoSubsectionCount = count($this->sections[$sectionIndex]['subsections']) - $manualSubsectionCount;
        if ($autoSubsectionCount > 0 && $remainingWeight > 0) {
            $weights = $this->distributeWeightPrecisely($remainingWeight, $autoSubsectionCount, 2);
            $weightIndex = 0;
            foreach ($this->sections[$sectionIndex]['subsections'] as $index => $subsection) {
                if (!($subsection['weight_manually_set'] ?? false)) {
                    $this->sections[$sectionIndex]['subsections'][$index]['weight'] = $weights[$weightIndex];
                    $weightIndex++;
                }
            }
        }
        foreach ($this->sections[$sectionIndex]['subsections'] as $subIndex => $subsection) {
            $this->redistributeFieldWeights($sectionIndex, $subIndex);
        }
    }
    public function getManualFieldWeightTotal($sectionIndex, $subsectionIndex = null)
    {
        $fields = $subsectionIndex !== null 
            ? ($this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'] ?? [])
            : ($this->sections[$sectionIndex]['fields'] ?? []);
        $total = 0;
        foreach ($fields as $field) {
            if (($field['is_weight_manual'] ?? false) && $field['type'] !== 'title') {
                $total += $field['weight'] ?? 0;
            }
        }
        return $total;
    }
    public function adjustChildWeightsProportionally($sectionIndex, $subsectionIndex = null, $newParentWeight)
    {
        if ($subsectionIndex !== null) {
            $fields = &$this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'];
            $oldParentWeight = $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['weight'] ?? 0;
        } else {
            $fields = &$this->sections[$sectionIndex]['fields'];
            $oldParentWeight = $this->sections[$sectionIndex]['weight'] ?? 0;
        }
        if ($oldParentWeight == 0) return;
        $ratio = $newParentWeight / $oldParentWeight;
        foreach ($fields as &$field) {
            if ($this->isDividerField($field['type'] ?? 'text')) continue;
            $field['weight'] = round(($field['weight'] ?? 0) * $ratio, 2);
        }
        unset($field); // Break the reference to prevent affecting subsequent operations
    }
    public function redistributeSubsectionWeightsByScore($sectionIndex)
    {
        if (!isset($this->sections[$sectionIndex]['subsections']) || 
            empty($this->sections[$sectionIndex]['subsections'])) {
            return;
        }
        $sectionWeight = $this->sections[$sectionIndex]['weight'] ?? 0;
        $subsections = &$this->sections[$sectionIndex]['subsections'];
        $totalSectionScore = 0;
        $subsectionScores = [];
        foreach ($subsections as $subsectionIndex => $subsection) {
            $subsectionScore = 0;
            if (isset($subsection['fields'])) {
                foreach ($subsection['fields'] as $field) {
                    if (!$this->isDividerField($field['type'] ?? 'text')) {
                        $subsectionScore += $field['score'] ?? 1;
                    }
                }
            }
            $subsectionScores[$subsectionIndex] = $subsectionScore;
            $totalSectionScore += $subsectionScore;
        }
        if ($totalSectionScore > 0) {
            foreach ($subsections as $subsectionIndex => &$subsection) {
                $subsection['weight'] = round(($subsectionScores[$subsectionIndex] / $totalSectionScore) * $sectionWeight, 3);
                $subsection['weight_manually_set'] = false; // Reset manual flag
            }
            unset($subsection);
        }
        foreach ($subsections as $subsectionIndex => $subsection) {
            $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
        }
        if (isset($this->sections[$sectionIndex]['fields']) && 
            !empty($this->sections[$sectionIndex]['fields'])) {
            $this->redistributeFieldWeights($sectionIndex, null);
        }
    }
}
