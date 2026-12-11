@php
  $initialNumberGroups = old('recommended_number_groups', $article->recommended_number_groups ?? []);
  if (! is_array($initialNumberGroups)) {
      $initialNumberGroups = [];
  }
  $normalizedInitialGroups = [];
  foreach ($initialNumberGroups as $item) {
      if (! is_array($item)) {
          continue;
      }
      $titleVal = trim((string) ($item['title'] ?? ''));
      $rawNums = $item['numbers'] ?? ($item['patterns'] ?? '');
      if (is_array($rawNums)) {
          $rawNumsStr = implode(' ', array_map('strval', $rawNums));
      } else {
          $rawNumsStr = trim((string) $rawNums);
      }
      preg_match_all('/\d{2,10}/', $rawNumsStr, $numMatches);
      $numsArr = array_values(array_unique($numMatches[0] ?? []));

      $rawExcluded = $item['excluded_numbers'] ?? ($item['exclude_numbers'] ?? '');
      if (is_array($rawExcluded)) {
          $rawExcludedStr = implode(' ', array_map('strval', $rawExcluded));
      } else {
          $rawExcludedStr = trim((string) $rawExcluded);
      }
      preg_match_all('/\d{1,7}/', $rawExcludedStr, $excludedMatches);
      $excludedArr = array_values(array_unique($excludedMatches[0] ?? []));

      if ($titleVal !== '' || $numsArr !== [] || $excludedArr !== []) {
          $normalizedInitialGroups[] = [
              'title' => $titleVal,
              'numbers' => $numsArr,
              'excluded_numbers' => $excludedArr,
          ];
      }
  }
  if ($normalizedInitialGroups === []) {
      $normalizedInitialGroups[] = ['title' => '', 'numbers' => [], 'excluded_numbers' => []];
  }

  $pairCatalogByTopic = \App\Models\PhoneNumber::goodPairsByTopic();
@endphp

<style>
  .rng-group-card {
    padding: 18px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #ffffff;
    display: flex;
    flex-direction: column;
    gap: 14px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
  }
  .rng-group-head {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 10px;
    align-items: center;
    padding-bottom: 14px;
    border-bottom: 1px solid #f1f5f9;
  }
  .rng-group-head__field {
    display: flex;
    flex-direction: column;
    gap: 4px;
  }
  .rng-group-head__label {
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
  }
  .rng-subbox {
    padding: 14px 16px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-left-width: 4px;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .rng-subbox--include {
    border-left-color: #d8a34a;
  }
  .rng-subbox--exclude {
    border-left-color: #e11d48;
  }
  .rng-subbox__head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }
  .rng-subbox__title {
    font-size: 13.5px;
    font-weight: 700;
    color: #1e293b;
  }
  .rng-input-row {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
  }
  .rng-input-row .admin-input {
    flex: 1;
    min-width: 220px;
    background: #ffffff;
    border-color: #cbd5e1;
  }
  .rng-btn {
    padding: 10px 14px;
    border-radius: 9px;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    white-space: nowrap;
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
  }
  .rng-btn--dark {
    border: 1px solid #1e293b;
    background: #1e293b;
    color: #ffffff;
  }
  .rng-btn--dark:hover {
    background: #334155;
    border-color: #334155;
  }
  .rng-btn--neutral {
    padding: 6px 12px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-size: 12.5px;
  }
  .rng-btn--neutral:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
  }
  .rng-btn--exclude {
    border: 1px solid #fda4af;
    background: #fff1f2;
    color: #be123c;
  }
  .rng-btn--exclude:hover {
    background: #ffe4e6;
    border-color: #fb7185;
  }
  .rng-btn--remove-group {
    align-self: end;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #64748b;
  }
  .rng-btn--remove-group:hover {
    border-color: #fecaca;
    background: #fef2f2;
    color: #dc2626;
  }
  .rng-digit-bar {
    display: flex;
    gap: 6px;
    align-items: center;
    flex-wrap: wrap;
  }
  .rng-digit-btn {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-weight: 700;
    font-size: 13px;
    cursor: pointer;
    line-height: 1;
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
  }
  .rng-digit-btn:hover {
    border-color: #94a3b8;
    background: #f1f5f9;
  }
  .rng-digit-btn.is-active {
    border-color: #be123c;
    background: #be123c;
    color: #ffffff;
  }
  .rng-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    min-height: 26px;
  }
  .rng-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 11px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 13px;
  }
  .rng-chip--include {
    background: #fdf8ed;
    border: 1px solid #e2c27c;
    color: #7c5210;
  }
  .rng-chip--include button {
    border: none;
    background: transparent;
    color: #9a6717;
    font-weight: 800;
    cursor: pointer;
    padding: 0 2px;
    line-height: 1;
  }
  .rng-chip--exclude {
    background: #fff1f2;
    border: 1px solid #fda4af;
    color: #9f1239;
  }
  .rng-chip--exclude button {
    border: none;
    background: transparent;
    color: #be123c;
    font-weight: 800;
    cursor: pointer;
    padding: 0 2px;
    line-height: 1;
  }
  @media (max-width: 640px) {
    .rng-group-head {
      grid-template-columns: 1fr;
    }
    .rng-input-row .admin-input {
      min-width: 100%;
    }
  }
</style>

<div class="admin-field" style="margin-top:20px; padding:18px; border:1px solid #e2e8f0; border-radius:14px; background:#f8fafc;">
  <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:14px; flex-wrap:wrap;">
    <div>
      <label style="margin-bottom:4px; font-weight:700; color:#1e293b; font-size:15px;">เบอร์มงคลแนะนำท้ายบทความ (เพิ่มเลขเอง หรือเลือกเลขคู่จากคลังความหมาย)</label>
      <p style="margin:0; font-size:12.5px; color:#64748b;">
        ตั้งชื่อหัวข้อ (เช่น <strong>เด็กเรียนดี</strong>) แล้วกำหนดเลขที่ต้องการให้มี และเลข/คู่เลขที่ <strong>ไม่ต้องการให้มีใน 7 ตัวท้าย</strong> ระบบจะสุ่มเบอร์ที่ตรงเงื่อนไขมาแสดงท้ายบทความให้อัตโนมัติ
      </p>
    </div>
    <button type="button" id="add-number-group-btn" class="rng-btn rng-btn--dark" style="padding:8px 14px;">
      + เพิ่มหัวข้อชุดเลข
    </button>
  </div>

  <div style="margin-bottom:14px; padding:12px 14px; border:1px solid #e2e8f0; border-radius:12px; background:#ffffff;">
    <label for="recommended_numbers_heading" style="display:block; margin-bottom:6px; font-size:13px; font-weight:700; color:#1e293b;">
      หัวข้อใหญ่ส่วนเบอร์มงคลแนะนำท้ายบทความ
    </label>
    <input
      type="text"
      id="recommended_numbers_heading"
      name="recommended_numbers_heading"
      class="admin-input"
      value="{{ old('recommended_numbers_heading', $article->recommended_numbers_heading ?? '') }}"
      placeholder="ค่าเริ่มต้น: เบอร์มงคลแนะนำสำหรับคุณ (เช่น เบอร์แนะนำสำหรับเด็กเรียนเก่ง, เบอร์แนะนำสำหรับสุขภาพคุณพ่อ)"
      maxlength="255"
    />
  </div>

  <div id="recommended-number-groups-list" style="display:flex; flex-direction:column; gap:14px;">
    @foreach ($normalizedInitialGroups as $idx => $group)
      <div class="number-group-row rng-group-card" data-number-group-row>
        <div class="rng-group-head">
          <div class="rng-group-head__field">
            <span class="rng-group-head__label">ชื่อหัวข้อชุดเลข</span>
            <input
              type="text"
              name="recommended_number_groups[{{ $idx }}][title]"
              class="admin-input"
              data-group-title
              value="{{ $group['title'] }}"
              placeholder="เช่น สุขภาพแข็งแรง อารมณ์แจ่มใส, เด็กเรียนดี"
            />
          </div>
          <button
            type="button"
            class="remove-number-group-btn rng-btn rng-btn--remove-group"
            onclick="removeNumberGroupRow(this)"
          >
            ลบหัวข้อ
          </button>
        </div>

        <div class="rng-subbox rng-subbox--include">
          <div class="rng-subbox__head">
            <span class="rng-subbox__title">เลขหรือชุดเลขที่ต้องการให้มีในเบอร์</span>
            <button
              type="button"
              data-toggle-pair-picker
              class="rng-btn rng-btn--neutral"
            >
              เลือกเลขคู่จากคลังความหมาย
            </button>
          </div>

          <div class="rng-input-row">
            <input
              type="text"
              class="admin-input"
              data-number-entry
              inputmode="numeric"
              placeholder="พิมพ์เลข เช่น 14, 45, 145, 654 แล้วกด Enter"
            />
            <button
              type="button"
              data-add-number-btn
              class="rng-btn rng-btn--dark"
            >
              + เพิ่มเลข
            </button>
          </div>

          <input
            type="hidden"
            name="recommended_number_groups[{{ $idx }}][numbers]"
            data-group-numbers-hidden
            value="{{ implode(' ', $group['numbers']) }}"
          />

          <div data-number-chips class="rng-chips">
            @forelse ($group['numbers'] as $num)
              <span data-chip="{{ $num }}" class="rng-chip rng-chip--include">
                <span>{{ $num }}</span>
                <button type="button" data-remove-chip="{{ $num }}" aria-label="ลบเลข {{ $num }}">×</button>
              </span>
            @empty
              <span data-empty-hint style="font-size:12px; color:#94a3b8;">ยังไม่ได้เพิ่มเลขในหัวข้อนี้</span>
            @endforelse
          </div>

          <div data-pair-picker-panel style="display:none; padding:12px; border:1px dashed #cbd5e1; border-radius:10px; background:#ffffff;"></div>
        </div>

        <div class="rng-subbox rng-subbox--exclude">
          <div class="rng-subbox__head">
            <span class="rng-subbox__title">เลขหรือคู่เลขที่ห้ามมีใน 7 ตัวท้าย (ไม่นับ 3 ตัวหน้า)</span>
          </div>

          <div class="rng-digit-bar">
            <span style="font-size:12px; font-weight:600; color:#64748b;">คลิกเลือกเลขเดี่ยว:</span>
            @for ($d = 0; $d <= 9; $d++)
              @php $digitStr = (string) $d; $isExcludedDigit = in_array($digitStr, $group['excluded_numbers'], true); @endphp
              <button
                type="button"
                data-toggle-excluded-digit="{{ $digitStr }}"
                class="rng-digit-btn {{ $isExcludedDigit ? 'is-active' : '' }}"
              >{{ $digitStr }}</button>
            @endfor
          </div>

          <div class="rng-input-row">
            <input
              type="text"
              class="admin-input"
              data-excluded-entry
              inputmode="numeric"
              placeholder="พิมพ์เลขเดี่ยวหรือคู่เลขที่ห้ามมี เช่น 0, 7, 13, 37, 67 แล้วกด Enter"
            />
            <button
              type="button"
              data-add-excluded-btn
              class="rng-btn rng-btn--exclude"
            >
              + เพิ่มเลขห้ามมี
            </button>
          </div>

          <input
            type="hidden"
            name="recommended_number_groups[{{ $idx }}][excluded_numbers]"
            data-group-excluded-hidden
            value="{{ implode(' ', $group['excluded_numbers']) }}"
          />

          <div data-excluded-chips class="rng-chips">
            @forelse ($group['excluded_numbers'] as $exNum)
              <span data-excluded-chip="{{ $exNum }}" class="rng-chip rng-chip--exclude">
                <span>ห้ามมี {{ $exNum }}</span>
                <button type="button" data-remove-excluded-chip="{{ $exNum }}" aria-label="ลบเลขห้ามมี {{ $exNum }}">×</button>
              </span>
            @empty
              <span data-excluded-empty-hint style="font-size:12px; color:#94a3b8;">ยังไม่ได้กำหนดเลขห้ามมีใน 7 ตัวท้าย</span>
            @endforelse
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>

<script>
  (function () {
    const listEl = document.getElementById('recommended-number-groups-list');
    const addGroupBtn = document.getElementById('add-number-group-btn');
    if (!listEl || !addGroupBtn) return;

    const PAIR_CATALOG = @json($pairCatalogByTopic, JSON_UNESCAPED_UNICODE);

    function parseNumbersFromString(str) {
      const matches = String(str || '').match(/\d{2,10}/g) || [];
      return Array.from(new Set(matches));
    }

    function parseExcludedFromString(str) {
      const matches = String(str || '').match(/\d{1,7}/g) || [];
      return Array.from(new Set(matches));
    }

    function getRowNumbers(row) {
      const hidden = row.querySelector('[data-group-numbers-hidden]');
      return parseNumbersFromString(hidden ? hidden.value : '');
    }

    function getRowExcludedNumbers(row) {
      const hidden = row.querySelector('[data-group-excluded-hidden]');
      return parseExcludedFromString(hidden ? hidden.value : '');
    }

    function renderRowChips(row, numbers) {
      const hidden = row.querySelector('[data-group-numbers-hidden]');
      const chipsWrap = row.querySelector('[data-number-chips]');
      if (hidden) hidden.value = numbers.join(' ');
      if (!chipsWrap) return;

      chipsWrap.innerHTML = '';
      if (numbers.length === 0) {
        const hint = document.createElement('span');
        hint.setAttribute('data-empty-hint', '');
        hint.style.cssText = 'font-size:12px; color:#94a3b8;';
        hint.textContent = 'ยังไม่ได้เพิ่มเลขในหัวข้อนี้';
        chipsWrap.appendChild(hint);
      } else {
        numbers.forEach((num) => {
          const chip = document.createElement('span');
          chip.setAttribute('data-chip', num);
          chip.className = 'rng-chip rng-chip--include';
          chip.innerHTML = `<span>${num}</span><button type="button" data-remove-chip="${num}" aria-label="ลบเลข ${num}">×</button>`;
          chipsWrap.appendChild(chip);
        });
      }

      syncPickerSelection(row, numbers);
    }

    function renderRowExcludedChips(row, excludedNumbers) {
      const hidden = row.querySelector('[data-group-excluded-hidden]');
      const chipsWrap = row.querySelector('[data-excluded-chips]');
      if (hidden) hidden.value = excludedNumbers.join(' ');
      if (!chipsWrap) return;

      chipsWrap.innerHTML = '';
      if (excludedNumbers.length === 0) {
        const hint = document.createElement('span');
        hint.setAttribute('data-excluded-empty-hint', '');
        hint.style.cssText = 'font-size:12px; color:#94a3b8;';
        hint.textContent = 'ยังไม่ได้กำหนดเลขห้ามมีใน 7 ตัวท้าย';
        chipsWrap.appendChild(hint);
      } else {
        excludedNumbers.forEach((num) => {
          const chip = document.createElement('span');
          chip.setAttribute('data-excluded-chip', num);
          chip.className = 'rng-chip rng-chip--exclude';
          chip.innerHTML = `<span>ห้ามมี ${num}</span><button type="button" data-remove-excluded-chip="${num}" aria-label="ลบเลขห้ามมี ${num}">×</button>`;
          chipsWrap.appendChild(chip);
        });
      }

      const excludedSet = new Set(excludedNumbers);
      row.querySelectorAll('[data-toggle-excluded-digit]').forEach((btn) => {
        const digit = btn.getAttribute('data-toggle-excluded-digit');
        btn.classList.toggle('is-active', excludedSet.has(digit));
      });
    }

    function syncPickerSelection(row, selectedNumbers) {
      const panel = row.querySelector('[data-pair-picker-panel]');
      if (!panel) return;
      const set = new Set(selectedNumbers);
      panel.querySelectorAll('[data-pick-pair]').forEach((btn) => {
        const pair = btn.getAttribute('data-pick-pair');
        const active = set.has(pair);
        btn.style.background = active ? '#fdf8ed' : '#ffffff';
        btn.style.borderColor = active ? '#e2c27c' : '#cbd5e1';
        btn.style.color = active ? '#7c5210' : '#334155';
        btn.setAttribute('data-selected', active ? '1' : '0');
        btn.textContent = active ? `✓ ${pair}` : pair;
      });
    }

    function renderPairPicker(row, activeTopicIndex = 0) {
      const panel = row.querySelector('[data-pair-picker-panel]');
      if (!panel || !Array.isArray(PAIR_CATALOG) || PAIR_CATALOG.length === 0) return;

      const topicItem = PAIR_CATALOG[activeTopicIndex] || PAIR_CATALOG[0];
      const selectedSet = new Set(getRowNumbers(row));

      panel.innerHTML = '';

      // Topic tabs
      const tabsWrap = document.createElement('div');
      tabsWrap.style.cssText = 'display:flex; flex-wrap:wrap; gap:6px; margin-bottom:10px;';
      PAIR_CATALOG.forEach((item, idx) => {
        const isActive = idx === activeTopicIndex;
        const tab = document.createElement('button');
        tab.type = 'button';
        tab.setAttribute('data-picker-topic-tab', String(idx));
        tab.style.cssText = isActive
          ? 'padding:5px 10px; border-radius:999px; border:1px solid #1e293b; background:#1e293b; color:#ffffff; font-weight:700; font-size:12px; cursor:pointer;'
          : 'padding:5px 10px; border-radius:999px; border:1px solid #cbd5e1; background:#ffffff; color:#334155; font-weight:600; font-size:12px; cursor:pointer;';
        tab.textContent = item.topic;
        tab.addEventListener('click', () => renderPairPicker(row, idx));
        tabsWrap.appendChild(tab);
      });
      panel.appendChild(tabsWrap);

      // Action bar for active topic
      const bar = document.createElement('div');
      bar.style.cssText = 'display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px; flex-wrap:wrap;';
      const barTitle = document.createElement('span');
      barTitle.style.cssText = 'font-size:12px; font-weight:700; color:#475569;';
      barTitle.textContent = `คลิกเลือกเลขคู่หมวด "${topicItem.topic}" (วางเมาส์เพื่อดูความหมาย):`;

      const selectAllBtn = document.createElement('button');
      selectAllBtn.type = 'button';
      selectAllBtn.setAttribute('data-pick-all-topic', topicItem.topic);
      selectAllBtn.style.cssText = 'padding:4px 10px; border-radius:7px; border:1px solid #cbd5e1; background:#f8fafc; color:#1e293b; font-weight:700; font-size:12px; cursor:pointer;';
      selectAllBtn.textContent = '+ เลือกทั้งหมดในหมวดนี้';
      selectAllBtn.addEventListener('click', () => {
        const existing = getRowNumbers(row);
        const topicPairs = topicItem.pairs.map((p) => p.pair);
        const merged = Array.from(new Set([...existing, ...topicPairs]));
        const titleInput = row.querySelector('[data-group-title]');
        if (titleInput && titleInput.value.trim() === '') {
          titleInput.value = topicItem.topic;
        }
        renderRowChips(row, merged);
      });

      bar.appendChild(barTitle);
      bar.appendChild(selectAllBtn);
      panel.appendChild(bar);

      // Pair meaning preview line
      const previewEl = document.createElement('div');
      previewEl.setAttribute('data-pair-meaning-preview', '');
      previewEl.style.cssText = 'font-size:12px; color:#64748b; min-height:18px; margin-bottom:8px;';
      previewEl.textContent = '';

      // Pair buttons grid
      const grid = document.createElement('div');
      grid.style.cssText = 'display:flex; flex-wrap:wrap; gap:6px;';
      topicItem.pairs.forEach((p) => {
        const active = selectedSet.has(p.pair);
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.setAttribute('data-pick-pair', p.pair);
        btn.setAttribute('data-selected', active ? '1' : '0');
        btn.title = p.meaning || `เลขคู่ ${p.pair}`;
        btn.style.cssText = active
          ? 'padding:5px 10px; border-radius:8px; border:1px solid #e2c27c; background:#fdf8ed; color:#7c5210; font-weight:700; font-size:13px; cursor:pointer;'
          : 'padding:5px 10px; border-radius:8px; border:1px solid #cbd5e1; background:#ffffff; color:#334155; font-weight:700; font-size:13px; cursor:pointer;';
        btn.textContent = active ? `✓ ${p.pair}` : p.pair;

        btn.addEventListener('mouseenter', () => {
          if (p.meaning) previewEl.textContent = `เลขคู่ ${p.pair}: ${p.meaning}`;
        });
        btn.addEventListener('click', () => {
          const current = getRowNumbers(row);
          const exists = current.includes(p.pair);
          const next = exists ? current.filter((n) => n !== p.pair) : [...current, p.pair];
          const titleInput = row.querySelector('[data-group-title]');
          if (!exists && titleInput && titleInput.value.trim() === '') {
            titleInput.value = topicItem.topic;
          }
          renderRowChips(row, next);
          if (p.meaning) previewEl.textContent = `เลขคู่ ${p.pair}: ${p.meaning}`;
        });
        grid.appendChild(btn);
      });

      panel.appendChild(previewEl);
      panel.appendChild(grid);
    }

    function commitEntryInput(row) {
      const entry = row.querySelector('[data-number-entry]');
      if (!entry) return;
      const incoming = parseNumbersFromString(entry.value);
      if (incoming.length === 0) {
        entry.value = '';
        return;
      }
      const existing = getRowNumbers(row);
      const merged = Array.from(new Set([...existing, ...incoming]));
      renderRowChips(row, merged);
      entry.value = '';
    }

    function commitExcludedInput(row) {
      const entry = row.querySelector('[data-excluded-entry]');
      if (!entry) return;
      const incoming = parseExcludedFromString(entry.value);
      if (incoming.length === 0) {
        entry.value = '';
        return;
      }
      const existing = getRowExcludedNumbers(row);
      const merged = Array.from(new Set([...existing, ...incoming]));
      renderRowExcludedChips(row, merged);
      entry.value = '';
    }

    function bindRowEvents(row) {
      const entry = row.querySelector('[data-number-entry]');
      const addNumBtn = row.querySelector('[data-add-number-btn]');
      const togglePickerBtn = row.querySelector('[data-toggle-pair-picker]');
      const pickerPanel = row.querySelector('[data-pair-picker-panel]');
      const chipsWrap = row.querySelector('[data-number-chips]');

      const excludedEntry = row.querySelector('[data-excluded-entry]');
      const addExcludedBtn = row.querySelector('[data-add-excluded-btn]');
      const excludedChipsWrap = row.querySelector('[data-excluded-chips]');

      if (addNumBtn) {
        addNumBtn.addEventListener('click', () => {
          commitEntryInput(row);
          entry?.focus();
        });
      }

      if (togglePickerBtn && pickerPanel) {
        togglePickerBtn.addEventListener('click', () => {
          const isOpen = pickerPanel.style.display !== 'none';
          if (isOpen) {
            pickerPanel.style.display = 'none';
          } else {
            renderPairPicker(row, 0);
            pickerPanel.style.display = 'block';
          }
        });
      }

      if (entry) {
        entry.addEventListener('keydown', (e) => {
          if (e.key === 'Enter' || e.key === ',' || e.key === ' ') {
            if (entry.value.trim() !== '') {
              e.preventDefault();
              commitEntryInput(row);
            }
          }
        });
        entry.addEventListener('blur', () => {
          if (entry.value.trim() !== '') {
            commitEntryInput(row);
          }
        });
      }

      if (chipsWrap) {
        chipsWrap.addEventListener('click', (e) => {
          const btn = e.target.closest('[data-remove-chip]');
          if (!btn) return;
          const targetNum = btn.getAttribute('data-remove-chip');
          const remaining = getRowNumbers(row).filter((n) => n !== targetNum);
          renderRowChips(row, remaining);
        });
      }

      if (addExcludedBtn) {
        addExcludedBtn.addEventListener('click', () => {
          commitExcludedInput(row);
          excludedEntry?.focus();
        });
      }

      if (excludedEntry) {
        excludedEntry.addEventListener('keydown', (e) => {
          if (e.key === 'Enter' || e.key === ',' || e.key === ' ') {
            if (excludedEntry.value.trim() !== '') {
              e.preventDefault();
              commitExcludedInput(row);
            }
          }
        });
        excludedEntry.addEventListener('blur', () => {
          if (excludedEntry.value.trim() !== '') {
            commitExcludedInput(row);
          }
        });
      }

      if (excludedChipsWrap) {
        excludedChipsWrap.addEventListener('click', (e) => {
          const btn = e.target.closest('[data-remove-excluded-chip]');
          if (!btn) return;
          const targetNum = btn.getAttribute('data-remove-excluded-chip');
          const remaining = getRowExcludedNumbers(row).filter((n) => n !== targetNum);
          renderRowExcludedChips(row, remaining);
        });
      }

      row.querySelectorAll('[data-toggle-excluded-digit]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const digit = btn.getAttribute('data-toggle-excluded-digit');
          const current = getRowExcludedNumbers(row);
          const exists = current.includes(digit);
          const next = exists ? current.filter((n) => n !== digit) : [...current, digit];
          renderRowExcludedChips(row, next);
        });
      });
    }

    function reindexRows() {
      const rows = listEl.querySelectorAll('[data-number-group-row]');
      rows.forEach((row, index) => {
        const titleInput = row.querySelector('[data-group-title]');
        const hiddenInput = row.querySelector('[data-group-numbers-hidden]');
        const excludedHiddenInput = row.querySelector('[data-group-excluded-hidden]');
        if (titleInput) titleInput.name = `recommended_number_groups[${index}][title]`;
        if (hiddenInput) hiddenInput.name = `recommended_number_groups[${index}][numbers]`;
        if (excludedHiddenInput) excludedHiddenInput.name = `recommended_number_groups[${index}][excluded_numbers]`;
      });
    }

    window.removeNumberGroupRow = function (btn) {
      const rows = listEl.querySelectorAll('[data-number-group-row]');
      const row = btn.closest('[data-number-group-row]');
      if (!row) return;
      if (rows.length <= 1) {
        const titleInput = row.querySelector('[data-group-title]');
        const entryInput = row.querySelector('[data-number-entry]');
        const excludedInput = row.querySelector('[data-excluded-entry]');
        if (titleInput) titleInput.value = '';
        if (entryInput) entryInput.value = '';
        if (excludedInput) excludedInput.value = '';
        renderRowChips(row, []);
        renderRowExcludedChips(row, []);
        return;
      }
      row.remove();
      reindexRows();
    };

    listEl.querySelectorAll('[data-number-group-row]').forEach(bindRowEvents);

    addGroupBtn.addEventListener('click', function () {
      const idx = listEl.querySelectorAll('[data-number-group-row]').length;
      const digitButtonsHtml = Array.from({ length: 10 }, (_, d) =>
        `<button type="button" data-toggle-excluded-digit="${d}" class="rng-digit-btn">${d}</button>`
      ).join('');

      const row = document.createElement('div');
      row.className = 'number-group-row rng-group-card';
      row.setAttribute('data-number-group-row', '');
      row.innerHTML = `
        <div class="rng-group-head">
          <div class="rng-group-head__field">
            <span class="rng-group-head__label">ชื่อหัวข้อชุดเลข</span>
            <input type="text" name="recommended_number_groups[${idx}][title]" class="admin-input" data-group-title placeholder="เช่น สุขภาพแข็งแรง อารมณ์แจ่มใส, เด็กเรียนดี" />
          </div>
          <button type="button" class="remove-number-group-btn rng-btn rng-btn--remove-group" onclick="removeNumberGroupRow(this)">ลบหัวข้อ</button>
        </div>
        <div class="rng-subbox rng-subbox--include">
          <div class="rng-subbox__head">
            <span class="rng-subbox__title">เลขหรือชุดเลขที่ต้องการให้มีในเบอร์</span>
            <button type="button" data-toggle-pair-picker class="rng-btn rng-btn--neutral">เลือกเลขคู่จากคลังความหมาย</button>
          </div>
          <div class="rng-input-row">
            <input type="text" class="admin-input" data-number-entry inputmode="numeric" placeholder="พิมพ์เลข เช่น 14, 45, 145, 654 แล้วกด Enter" />
            <button type="button" data-add-number-btn class="rng-btn rng-btn--dark">+ เพิ่มเลข</button>
          </div>
          <input type="hidden" name="recommended_number_groups[${idx}][numbers]" data-group-numbers-hidden value="" />
          <div data-number-chips class="rng-chips">
            <span data-empty-hint style="font-size:12px; color:#94a3b8;">ยังไม่ได้เพิ่มเลขในหัวข้อนี้</span>
          </div>
          <div data-pair-picker-panel style="display:none; padding:12px; border:1px dashed #cbd5e1; border-radius:10px; background:#ffffff;"></div>
        </div>
        <div class="rng-subbox rng-subbox--exclude">
          <div class="rng-subbox__head">
            <span class="rng-subbox__title">เลขหรือคู่เลขที่ห้ามมีใน 7 ตัวท้าย (ไม่นับ 3 ตัวหน้า)</span>
          </div>
          <div class="rng-digit-bar">
            <span style="font-size:12px; font-weight:600; color:#64748b;">คลิกเลือกเลขเดี่ยว:</span>
            ${digitButtonsHtml}
          </div>
          <div class="rng-input-row">
            <input type="text" class="admin-input" data-excluded-entry inputmode="numeric" placeholder="พิมพ์เลขเดี่ยวหรือคู่เลขที่ห้ามมี เช่น 0, 7, 13, 37, 67 แล้วกด Enter" />
            <button type="button" data-add-excluded-btn class="rng-btn rng-btn--exclude">+ เพิ่มเลขห้ามมี</button>
          </div>
          <input type="hidden" name="recommended_number_groups[${idx}][excluded_numbers]" data-group-excluded-hidden value="" />
          <div data-excluded-chips class="rng-chips">
            <span data-excluded-empty-hint style="font-size:12px; color:#94a3b8;">ยังไม่ได้กำหนดเลขห้ามมีใน 7 ตัวท้าย</span>
          </div>
        </div>
      `;
      listEl.appendChild(row);
      bindRowEvents(row);
      row.querySelector('[data-group-title]')?.focus();
    });

    const parentForm = listEl.closest('form');
    if (parentForm) {
      parentForm.addEventListener('submit', function () {
        listEl.querySelectorAll('[data-number-group-row]').forEach((row) => {
          commitEntryInput(row);
          commitExcludedInput(row);
        });
      }, true);
    }
  })();
</script>
