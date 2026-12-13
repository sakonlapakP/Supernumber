@php
  $rawCardSections = old('card_sections', $article->card_sections ?? []);
  if (! is_array($rawCardSections)) {
      $rawCardSections = [];
  }

  $initialCardSections = [];
  foreach ($rawCardSections as $item) {
      if (! is_array($item)) {
          continue;
      }

      $highlightsText = '';
      if (isset($item['highlights_text'])) {
          $highlightsText = (string) $item['highlights_text'];
      } elseif (isset($item['highlights'])) {
          $highlightsText = is_array($item['highlights'])
              ? implode("\n", array_map('strval', $item['highlights']))
              : (string) $item['highlights'];
      }

      $numbersText = is_array($item['numbers'] ?? null)
          ? implode(', ', array_map('strval', $item['numbers']))
          : (string) ($item['numbers'] ?? '');

      $excludedText = is_array($item['excluded_numbers'] ?? null)
          ? implode(', ', array_map('strval', $item['excluded_numbers']))
          : (string) ($item['excluded_numbers'] ?? '');

      $initialCardSections[] = [
          'id' => (string) ($item['id'] ?? ''),
          'pair_badge' => (string) ($item['pair_badge'] ?? ''),
          'title' => (string) ($item['title'] ?? ''),
          'tagline' => (string) ($item['tagline'] ?? ''),
          'summary' => (string) ($item['summary'] ?? ''),
          'highlights_text' => $highlightsText,
          'suitable_for' => (string) ($item['suitable_for'] ?? ''),
          'image_path' => (string) ($item['image_path'] ?? ''),
          'numbers' => $numbersText,
          'excluded_numbers' => $excludedText,
      ];
  }

  if ($initialCardSections === []) {
      $initialCardSections[] = [
          'id' => '',
          'pair_badge' => '',
          'title' => '',
          'tagline' => '',
          'summary' => '',
          'highlights_text' => '',
          'suitable_for' => '',
          'image_path' => '',
          'numbers' => '',
          'excluded_numbers' => '',
      ];
  }

  $multiNumbersHeading = old('recommended_numbers_heading', $article->recommended_numbers_heading ?? '');
@endphp

<style>
  .mc-editor {
    margin-top: 24px;
    padding: 24px;
    border: 1.5px solid rgba(216, 163, 74, 0.32);
    border-radius: 16px;
    background: linear-gradient(180deg, #fffdf9 0%, #faf5eb 100%);
  }

  .mc-editor__head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    margin-bottom: 18px;
    padding-bottom: 14px;
    border-bottom: 1px solid rgba(216, 163, 74, 0.22);
  }

  .mc-editor__title {
    margin: 0;
    font-size: 18px;
    font-weight: 800;
    color: #1e1915;
  }

  .mc-editor__desc {
    margin: 4px 0 0;
    font-size: 13.5px;
    color: #6b5e54;
    line-height: 1.6;
  }

  .mc-editor__list {
    display: flex;
    flex-direction: column;
    gap: 18px;
  }

  .mc-card {
    background: #ffffff;
    border: 1.5px solid rgba(216, 163, 74, 0.26);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 8px 22px rgba(45, 33, 24, 0.05);
  }

  .mc-card__bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    padding: 12px 18px;
    background: #1d1816;
    color: #f4d38b;
  }

  .mc-card__index {
    font-size: 14px;
    font-weight: 800;
    letter-spacing: 0.03em;
  }

  .mc-card__tools {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .mc-card__tool-btn {
    padding: 5px 11px;
    border-radius: 8px;
    border: 1px solid rgba(244, 211, 139, 0.35);
    background: rgba(255, 255, 255, 0.08);
    color: #f4d38b;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .mc-card__tool-btn:hover {
    background: rgba(244, 211, 139, 0.2);
    color: #ffffff;
  }

  .mc-card__tool-btn--danger {
    border-color: rgba(248, 113, 113, 0.45);
    color: #fca5a5;
  }

  .mc-card__tool-btn--danger:hover {
    background: #dc2626;
    border-color: #dc2626;
    color: #ffffff;
  }

  .mc-card__body {
    display: grid;
    grid-template-columns: 270px minmax(0, 1fr);
    gap: 20px;
    padding: 20px;
    align-items: start;
  }

  .mc-card__media-col {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .mc-card__drop {
    border: 1.5px dashed rgba(216, 163, 74, 0.45);
    border-radius: 12px;
    padding: 14px;
    background: #fdfbf7;
    text-align: center;
    cursor: pointer;
    position: relative;
    transition: all 0.2s ease;
  }

  .mc-card__drop.is-dragover {
    border-color: #d8a34a;
    background: #fcf4df;
  }

  .mc-card__file-input {
    position: absolute;
    width: 1px;
    height: 1px;
    opacity: 0;
    overflow: hidden;
  }

  .mc-card__drop-label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #5a4838;
    margin-bottom: 8px;
    cursor: pointer;
  }

  .mc-card__browse-btn {
    padding: 6px 12px;
    border-radius: 8px;
    border: 1px solid rgba(216, 163, 74, 0.45);
    background: #ffffff;
    color: #4b382a;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
  }

  .mc-card__preview-wrap {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  .mc-card__preview-img {
    width: 100%;
    aspect-ratio: 1 / 1;
    object-fit: cover;
    border-radius: 12px;
    border: 1.5px solid rgba(216, 163, 74, 0.35);
    background: #1f1914;
    display: block;
  }

  .mc-card__preview-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 12px;
    color: #6b5e54;
  }

  .mc-card__clear-img {
    padding: 4px 10px;
    border-radius: 6px;
    border: 1px solid #fecaca;
    background: #fef2f2;
    color: #b91c1c;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
  }

  .mc-card__fields {
    display: flex;
    flex-direction: column;
    gap: 14px;
  }

  .mc-card__row-2 {
    display: grid;
    grid-template-columns: 180px minmax(0, 1fr);
    gap: 12px;
  }

  .mc-card__row-equal {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
  }

  .mc-card__sublabel {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #4b382a;
    margin-bottom: 5px;
  }

  .mc-card__hint {
    margin: 4px 0 0;
    font-size: 12px;
    color: #7c6f64;
  }

  .mc-editor__add-bar {
    margin-top: 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
  }

  .mc-editor__add-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 10px;
    border: 1.5px solid #d8a34a;
    background: #1d1816;
    color: #f4d38b;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .mc-editor__add-btn:hover {
    background: #35281e;
    color: #ffffff;
  }

  .mc-editor__numbers-heading {
    margin-top: 20px;
    padding-top: 18px;
    border-top: 1px solid rgba(216, 163, 74, 0.24);
  }

  @media (max-width: 900px) {
    .mc-card__body {
      grid-template-columns: 1fr;
    }

    .mc-card__row-2,
    .mc-card__row-equal {
      grid-template-columns: 1fr;
    }
  }
</style>

<div class="mc-editor" id="multi-card-editor" data-multi-card-editor>
  <div class="mc-editor__head">
    <div>
      <h3 class="mc-editor__title">จัดการการ์ดเนื้อหาหลายรูป (เรียงต่อเนื่องบนหน้าเว็บ)</h3>
      <p class="mc-editor__desc">
        แต่ละการ์ดแสดงรูปภาพสะอาดคู่กับคำอธิบายและจุดเด่น โดยเบอร์ว่างที่ผูกกับแต่ละการ์ดจะไปรวมอยู่ในโซนเบอร์แนะนำด้านล่าง 1 บล็อกพร้อมแท็บกรองอัตโนมัติ
      </p>
    </div>
    <button type="button" class="mc-editor__add-btn" data-mc-add-top>
      + เพิ่มการ์ดใหม่
    </button>
  </div>

  <div class="mc-editor__list" data-mc-list>
    @foreach ($initialCardSections as $idx => $card)
      @php
        $imgPath = trim((string) ($card['image_path'] ?? ''));
        $imgUrl = $imgPath !== '' ? asset('storage/' . ltrim($imgPath, '/')) : '';
      @endphp
      <div class="mc-card" data-mc-card>
        <div class="mc-card__bar">
          <span class="mc-card__index" data-mc-index-label>การ์ดที่ {{ $idx + 1 }}</span>
          <div class="mc-card__tools">
            <button type="button" class="mc-card__tool-btn" data-mc-move-up>เลื่อนขึ้น</button>
            <button type="button" class="mc-card__tool-btn" data-mc-move-down>เลื่อนลง</button>
            <button type="button" class="mc-card__tool-btn mc-card__tool-btn--danger" data-mc-remove>ลบการ์ด</button>
          </div>
        </div>

        <div class="mc-card__body">
          <div class="mc-card__media-col">
            <span class="mc-card__sublabel">รูปภาพของการ์ด (จัตุรัส 1:1)</span>
            <input type="hidden" name="card_sections[{{ $idx }}][id]" value="{{ $card['id'] }}" data-mc-field="id" />
            <input type="hidden" name="card_sections[{{ $idx }}][image_path]" value="{{ $imgPath }}" data-mc-field="image_path" data-mc-image-path />

            <div class="mc-card__drop" data-mc-drop>
              <input type="file" class="mc-card__file-input" accept="image/jpeg,image/png,image/webp" data-mc-file-input />
              <span class="mc-card__drop-label" data-mc-drop-text>{{ $imgPath !== '' ? 'ลากรูปใหม่มาวางเพื่อเปลี่ยนรูป' : 'ลากรูปมาวางที่นี่ หรือคลิกเลือกไฟล์' }}</span>
              <button type="button" class="mc-card__browse-btn" data-mc-browse>เลือกไฟล์รูป</button>
            </div>

            <div class="mc-card__preview-wrap" data-mc-preview-wrap style="{{ $imgPath !== '' ? '' : 'display:none;' }}">
              <img src="{{ $imgUrl }}" alt="ตัวอย่างรูปการ์ด" class="mc-card__preview-img" data-mc-preview-img />
              <div class="mc-card__preview-meta">
                <span data-mc-preview-status>{{ $imgPath !== '' ? 'รูปปัจจุบันพร้อมใช้งาน' : '' }}</span>
                <button type="button" class="mc-card__clear-img" data-mc-clear-img>ลบรูป</button>
              </div>
            </div>
          </div>

          <div class="mc-card__fields">
            <div class="mc-card__row-2">
              <div>
                <label class="mc-card__sublabel">ป้ายคู่เลข / ป้ายสั้น</label>
                <input
                  type="text"
                  name="card_sections[{{ $idx }}][pair_badge]"
                  value="{{ $card['pair_badge'] }}"
                  class="admin-input"
                  placeholder="เช่น 36 + 24"
                  data-mc-field="pair_badge"
                />
              </div>
              <div>
                <label class="mc-card__sublabel">หัวข้อการ์ด *</label>
                <input
                  type="text"
                  name="card_sections[{{ $idx }}][title]"
                  value="{{ $card['title'] }}"
                  class="admin-input"
                  placeholder="เช่น 36 + 24 สมหวังดั่งใจ เสน่ห์แรงและมีคนรักเอ็นดู"
                  data-mc-field="title"
                />
              </div>
            </div>

            <div>
              <label class="mc-card__sublabel">คำโปรยสั้นใต้หัวข้อ</label>
              <input
                type="text"
                name="card_sections[{{ $idx }}][tagline]"
                value="{{ $card['tagline'] }}"
                class="admin-input"
                placeholder="เช่น คู่เลขสายโรแมนติก ผสานแรงดึงดูดเข้ากับความอ่อนโยน"
                data-mc-field="tagline"
              />
            </div>

            <div>
              <label class="mc-card__sublabel">คำอธิบายเนื้อหา</label>
              <textarea
                name="card_sections[{{ $idx }}][summary]"
                class="admin-input"
                rows="3"
                style="padding-top: 10px;"
                placeholder="อธิบายความหมายและพลังของคู่เลขหรือหัวข้อนี้..."
                data-mc-field="summary"
              >{{ $card['summary'] }}</textarea>
            </div>

            <div class="mc-card__row-equal">
              <div>
                <label class="mc-card__sublabel">จุดเด่น (1 บรรทัดต่อ 1 ข้อ)</label>
                <textarea
                  name="card_sections[{{ $idx }}][highlights_text]"
                  class="admin-input"
                  rows="3"
                  style="padding-top: 10px;"
                  placeholder="เพิ่มแรงดึงดูดและเสน่ห์เฉพาะตัว&#10;สื่อสารอ่อนโยน เข้าใจกันมากขึ้น"
                  data-mc-field="highlights_text"
                >{{ $card['highlights_text'] }}</textarea>
              </div>
              <div>
                <label class="mc-card__sublabel">เหมาะสำหรับ</label>
                <textarea
                  name="card_sections[{{ $idx }}][suitable_for]"
                  class="admin-input"
                  rows="3"
                  style="padding-top: 10px;"
                  placeholder="เช่น คนโสดที่อยากเปิดรับความรักคุณภาพ หรือคนมีคู่ที่อยากเติมความหวาน"
                  data-mc-field="suitable_for"
                >{{ $card['suitable_for'] }}</textarea>
              </div>
            </div>

            <div class="mc-card__row-equal">
              <div>
                <label class="mc-card__sublabel">คู่เลขแนะนำของแท็บนี้ (ดึงเบอร์ว่างอัตโนมัติ)</label>
                <input
                  type="text"
                  name="card_sections[{{ $idx }}][numbers]"
                  value="{{ $card['numbers'] }}"
                  class="admin-input"
                  placeholder="เช่น 36, 24"
                  data-mc-field="numbers"
                />
                <p class="mc-card__hint">คั่นด้วยจุลภาคหรือเว้นวรรค ระบบจะคัดเบอร์ว่างที่มีคู่เลขเหล่านี้ให้ไม่ซ้ำข้ามการ์ด</p>
              </div>
              <div>
                <label class="mc-card__sublabel">เลขต้องห้าม (ไม่บังคับ)</label>
                <input
                  type="text"
                  name="card_sections[{{ $idx }}][excluded_numbers]"
                  value="{{ $card['excluded_numbers'] }}"
                  class="admin-input"
                  placeholder="เช่น 0, 7, 13"
                  data-mc-field="excluded_numbers"
                />
                <p class="mc-card__hint">ตัดเบอร์ที่มีเลขเหล่านี้ออกจาก 7 หลักท้าย</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="mc-editor__add-bar">
    <button type="button" class="mc-editor__add-btn" data-mc-add-bottom>
      + เพิ่มการ์ดใหม่
    </button>
    <span class="mc-card__hint" data-mc-count-note></span>
  </div>

  <div class="mc-editor__numbers-heading">
    <label for="multi_recommended_numbers_heading" class="mc-card__sublabel">หัวข้อโซนเบอร์ว่างรวมด้านล่างบทความ</label>
    <input
      type="text"
      id="multi_recommended_numbers_heading"
      name="recommended_numbers_heading"
      class="admin-input"
      value="{{ $multiNumbersHeading }}"
      placeholder="เช่น เบอร์มงคลความรักพร้อมจองทั้งหมด (เว้นว่างใช้ค่าเริ่มต้น)"
      data-mc-heading-input
    />
  </div>
</div>

<template id="mc-card-template">
  <div class="mc-card" data-mc-card>
    <div class="mc-card__bar">
      <span class="mc-card__index" data-mc-index-label>การ์ดที่ 1</span>
      <div class="mc-card__tools">
        <button type="button" class="mc-card__tool-btn" data-mc-move-up>เลื่อนขึ้น</button>
        <button type="button" class="mc-card__tool-btn" data-mc-move-down>เลื่อนลง</button>
        <button type="button" class="mc-card__tool-btn mc-card__tool-btn--danger" data-mc-remove>ลบการ์ด</button>
      </div>
    </div>

    <div class="mc-card__body">
      <div class="mc-card__media-col">
        <span class="mc-card__sublabel">รูปภาพของการ์ด (จัตุรัส 1:1)</span>
        <input type="hidden" name="card_sections[__INDEX__][id]" value="" data-mc-field="id" />
        <input type="hidden" name="card_sections[__INDEX__][image_path]" value="" data-mc-field="image_path" data-mc-image-path />

        <div class="mc-card__drop" data-mc-drop>
          <input type="file" class="mc-card__file-input" accept="image/jpeg,image/png,image/webp" data-mc-file-input />
          <span class="mc-card__drop-label" data-mc-drop-text>ลากรูปมาวางที่นี่ หรือคลิกเลือกไฟล์</span>
          <button type="button" class="mc-card__browse-btn" data-mc-browse>เลือกไฟล์รูป</button>
        </div>

        <div class="mc-card__preview-wrap" data-mc-preview-wrap style="display:none;">
          <img src="" alt="ตัวอย่างรูปการ์ด" class="mc-card__preview-img" data-mc-preview-img />
          <div class="mc-card__preview-meta">
            <span data-mc-preview-status></span>
            <button type="button" class="mc-card__clear-img" data-mc-clear-img>ลบรูป</button>
          </div>
        </div>
      </div>

      <div class="mc-card__fields">
        <div class="mc-card__row-2">
          <div>
            <label class="mc-card__sublabel">ป้ายคู่เลข / ป้ายสั้น</label>
            <input type="text" name="card_sections[__INDEX__][pair_badge]" value="" class="admin-input" placeholder="เช่น 36 + 24" data-mc-field="pair_badge" />
          </div>
          <div>
            <label class="mc-card__sublabel">หัวข้อการ์ด *</label>
            <input type="text" name="card_sections[__INDEX__][title]" value="" class="admin-input" placeholder="เช่น 36 + 24 สมหวังดั่งใจ เสน่ห์แรงและมีคนรักเอ็นดู" data-mc-field="title" />
          </div>
        </div>

        <div>
          <label class="mc-card__sublabel">คำโปรยสั้นใต้หัวข้อ</label>
          <input type="text" name="card_sections[__INDEX__][tagline]" value="" class="admin-input" placeholder="เช่น คู่เลขสายโรแมนติก ผสานแรงดึงดูดเข้ากับความอ่อนโยน" data-mc-field="tagline" />
        </div>

        <div>
          <label class="mc-card__sublabel">คำอธิบายเนื้อหา</label>
          <textarea name="card_sections[__INDEX__][summary]" class="admin-input" rows="3" style="padding-top: 10px;" placeholder="อธิบายความหมายและพลังของคู่เลขหรือหัวข้อนี้..." data-mc-field="summary"></textarea>
        </div>

        <div class="mc-card__row-equal">
          <div>
            <label class="mc-card__sublabel">จุดเด่น (1 บรรทัดต่อ 1 ข้อ)</label>
            <textarea name="card_sections[__INDEX__][highlights_text]" class="admin-input" rows="3" style="padding-top: 10px;" placeholder="เพิ่มแรงดึงดูดและเสน่ห์เฉพาะตัว&#10;สื่อสารอ่อนโยน เข้าใจกันมากขึ้น" data-mc-field="highlights_text"></textarea>
          </div>
          <div>
            <label class="mc-card__sublabel">เหมาะสำหรับ</label>
            <textarea name="card_sections[__INDEX__][suitable_for]" class="admin-input" rows="3" style="padding-top: 10px;" placeholder="เช่น คนโสดที่อยากเปิดรับความรักคุณภาพ หรือคนมีคู่ที่อยากเติมความหวาน" data-mc-field="suitable_for"></textarea>
          </div>
        </div>

        <div class="mc-card__row-equal">
          <div>
            <label class="mc-card__sublabel">คู่เลขแนะนำของแท็บนี้ (ดึงเบอร์ว่างอัตโนมัติ)</label>
            <input type="text" name="card_sections[__INDEX__][numbers]" value="" class="admin-input" placeholder="เช่น 36, 24" data-mc-field="numbers" />
            <p class="mc-card__hint">คั่นด้วยจุลภาคหรือเว้นวรรค ระบบจะคัดเบอร์ว่างที่มีคู่เลขเหล่านี้ให้ไม่ซ้ำข้ามการ์ด</p>
          </div>
          <div>
            <label class="mc-card__sublabel">เลขต้องห้าม (ไม่บังคับ)</label>
            <input type="text" name="card_sections[__INDEX__][excluded_numbers]" value="" class="admin-input" placeholder="เช่น 0, 7, 13" data-mc-field="excluded_numbers" />
            <p class="mc-card__hint">ตัดเบอร์ที่มีเลขเหล่านี้ออกจาก 7 หลักท้าย</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
  (function () {
    const root = document.querySelector('[data-multi-card-editor]');
    const tpl = document.getElementById('mc-card-template');
    if (!root || !tpl) return;

    const list = root.querySelector('[data-mc-list]');
    const countNote = root.querySelector('[data-mc-count-note]');
    window.articlePendingUploads = window.articlePendingUploads || 0;

    const compressCardImage = (file, cb) => {
      const img = new Image();
      const objectUrl = URL.createObjectURL(file);
      img.onload = () => {
        URL.revokeObjectURL(objectUrl);
        const MAX = 1080;
        let w = img.width;
        let h = img.height;
        if (w > MAX || h > MAX) {
          if (w > h) {
            h = Math.round((h * MAX) / w);
            w = MAX;
          } else {
            w = Math.round((w * MAX) / h);
            h = MAX;
          }
        }
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        canvas.getContext('2d').drawImage(img, 0, 0, w, h);
        canvas.toBlob((blob) => cb(blob || file), 'image/jpeg', 0.85);
      };
      img.onerror = () => {
        URL.revokeObjectURL(objectUrl);
        cb(file);
      };
      img.src = objectUrl;
    };

    const uploadCardImage = async (card, file) => {
      const maxSize = 5 * 1024 * 1024;
      if (!file || !file.type.startsWith('image/')) return;
      if (file.size > maxSize) {
        alert('ไฟล์รูปใหญ่เกิน 5 MB กรุณาเลือกรูปที่เล็กลง');
        return;
      }

      const pathInput = card.querySelector('[data-mc-image-path]');
      const previewWrap = card.querySelector('[data-mc-preview-wrap]');
      const previewImg = card.querySelector('[data-mc-preview-img]');
      const statusEl = card.querySelector('[data-mc-preview-status]');
      const dropText = card.querySelector('[data-mc-drop-text]');

      window.articlePendingUploads += 1;
      previewWrap.style.display = 'flex';
      previewImg.src = URL.createObjectURL(file);
      statusEl.textContent = 'กำลังอัปโหลดรูป...';

      try {
        const blob = await new Promise((resolve) => compressCardImage(file, resolve));
        const fd = new FormData();
        fd.append('img', blob, 'card.jpg');
        fd.append(
          '_token',
          document.querySelector('meta[name="csrf-token"]')?.content ||
            document.querySelector('input[name="_token"]')?.value ||
            ''
        );

        const resp = await fetch('/p/img', { method: 'POST', body: fd });
        const json = await resp.json();

        if (json.ok && json.path) {
          pathInput.value = json.path;
          statusEl.textContent = `อัปโหลดแล้ว (${Math.round(blob.size / 1024)} KB)`;
          dropText.textContent = 'ลากรูปใหม่มาวางเพื่อเปลี่ยนรูป';
        } else {
          pathInput.value = '';
          previewWrap.style.display = 'none';
          statusEl.textContent = json.error || 'อัปโหลดไม่สำเร็จ';
          alert('อัปโหลดรูปไม่สำเร็จ: ' + (json.error || 'กรุณาลองใหม่'));
        }
      } catch (err) {
        pathInput.value = '';
        statusEl.textContent = 'เกิดข้อผิดพลาดในการอัปโหลด';
        alert('อัปโหลดรูปไม่สำเร็จ: ' + err.message);
      } finally {
        window.articlePendingUploads = Math.max(0, window.articlePendingUploads - 1);
      }
    };

    const reindexCards = () => {
      const cards = Array.from(list.querySelectorAll('[data-mc-card]'));
      cards.forEach((card, index) => {
        const label = card.querySelector('[data-mc-index-label]');
        if (label) label.textContent = `การ์ดที่ ${index + 1}`;

        card.querySelectorAll('[data-mc-field]').forEach((input) => {
          const field = input.getAttribute('data-mc-field');
          input.setAttribute('name', `card_sections[${index}][${field}]`);
        });

        const upBtn = card.querySelector('[data-mc-move-up]');
        const downBtn = card.querySelector('[data-mc-move-down]');
        if (upBtn) upBtn.disabled = index === 0;
        if (downBtn) downBtn.disabled = index === cards.length - 1;
      });

      if (countNote) {
        countNote.textContent = `ทั้งหมด ${cards.length} การ์ด`;
      }
    };

    const bindCard = (card) => {
      if (card.dataset.mcBound === '1') return;
      card.dataset.mcBound = '1';

      const drop = card.querySelector('[data-mc-drop]');
      const fileInput = card.querySelector('[data-mc-file-input]');
      const browseBtn = card.querySelector('[data-mc-browse]');
      const clearBtn = card.querySelector('[data-mc-clear-img]');
      const pathInput = card.querySelector('[data-mc-image-path]');
      const previewWrap = card.querySelector('[data-mc-preview-wrap]');
      const previewImg = card.querySelector('[data-mc-preview-img]');
      const statusEl = card.querySelector('[data-mc-preview-status]');
      const dropText = card.querySelector('[data-mc-drop-text]');

      if (browseBtn && fileInput) {
        browseBtn.addEventListener('click', (e) => {
          e.preventDefault();
          fileInput.click();
        });
      }

      if (drop && fileInput) {
        drop.addEventListener('click', (e) => {
          if (e.target === browseBtn || e.target === fileInput) return;
          fileInput.click();
        });
        ['dragover', 'dragenter'].forEach((evt) => {
          drop.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            drop.classList.add('is-dragover');
          });
        });
        ['dragleave', 'dragend', 'drop'].forEach((evt) => {
          drop.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            drop.classList.remove('is-dragover');
          });
        });
        drop.addEventListener('drop', (e) => {
          if (e.dataTransfer?.files?.[0]) {
            uploadCardImage(card, e.dataTransfer.files[0]);
          }
        });
      }

      if (fileInput) {
        fileInput.addEventListener('change', (e) => {
          if (e.target.files?.[0]) {
            uploadCardImage(card, e.target.files[0]);
          }
        });
      }

      if (clearBtn) {
        clearBtn.addEventListener('click', () => {
          pathInput.value = '';
          previewImg.src = '';
          previewWrap.style.display = 'none';
          statusEl.textContent = '';
          dropText.textContent = 'ลากรูปมาวางที่นี่ หรือคลิกเลือกไฟล์';
          if (fileInput) fileInput.value = '';
        });
      }

      card.querySelector('[data-mc-move-up]')?.addEventListener('click', () => {
        const prev = card.previousElementSibling;
        if (prev) {
          list.insertBefore(card, prev);
          reindexCards();
        }
      });

      card.querySelector('[data-mc-move-down]')?.addEventListener('click', () => {
        const next = card.nextElementSibling;
        if (next) {
          list.insertBefore(next, card);
          reindexCards();
        }
      });

      card.querySelector('[data-mc-remove]')?.addEventListener('click', () => {
        const cards = list.querySelectorAll('[data-mc-card]');
        if (cards.length <= 1) {
          alert('บทความหลายรูปต้องมีอย่างน้อย 1 การ์ด');
          return;
        }
        if (confirm('ยืนยันลบการ์ดนี้?')) {
          card.remove();
          reindexCards();
        }
      });
    };

    const addNewCard = () => {
      const nextIndex = list.querySelectorAll('[data-mc-card]').length;
      const html = tpl.innerHTML.replace(/__INDEX__/g, String(nextIndex));
      const wrapper = document.createElement('div');
      wrapper.innerHTML = html.trim();
      const newCard = wrapper.firstElementChild;
      list.appendChild(newCard);
      bindCard(newCard);
      reindexCards();
      newCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };

    Array.from(list.querySelectorAll('[data-mc-card]')).forEach(bindCard);
    reindexCards();

    root.querySelector('[data-mc-add-top]')?.addEventListener('click', addNewCard);
    root.querySelector('[data-mc-add-bottom]')?.addEventListener('click', addNewCard);
  })();
</script>
