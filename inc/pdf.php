<?php
/**
 * 极简 PDF 生成器（支持中文，嵌入系统 TrueType 字体）
 * 仅实现导出人员资料所需的表格排版能力。
 */
class SimplePdfCjk
{
    private $fontPath;
    private $fontData;
    private $numGlyphs = 0;
    private $unitsPerEm = 1000;
    private $numberOfHMetrics = 0;
    private $advance = array();      // gid => 字体单位宽度
    private $cmapFormat = 0;
    private $cmapSub = 0;
    private $cmap12 = array();       // array(array(start,end,startGid), ...)
    private $cmap4 = null;           // 解析后的 format 4 段
    private $ascent = 880;
    private $descent = -120;

    private $pageW = 842;   // A4 横向
    private $pageH = 595;
    private $margin = 24;
    private $rowH = 19;
    private $cols = array(60, 80, 60, 58, 70, 130, 130, 118, 80);

    private $pages = array();
    private $images = array();   // name => array(path, type, w, h)
    private $imageSeq = 0;

    public function __construct($fontPath)
    {
        $this->fontPath = $fontPath;
        $this->fontData = @file_get_contents($fontPath);
        if ($this->fontData === false || strlen($this->fontData) < 1024) {
            throw new Exception('字体文件不可用：' . $fontPath);
        }
        $this->parseFont();
    }

    private static function u16($d, $o)
    {
        $v = unpack('n', substr($d, $o, 2));
        return $v[1];
    }

    private static function s16($d, $o)
    {
        $v = unpack('n', substr($d, $o, 2));
        $v = $v[1];
        return $v >= 0x8000 ? $v - 0x10000 : $v;
    }

    private static function u32($d, $o)
    {
        $v = unpack('N', substr($d, $o, 4));
        return $v[1];
    }

    private function parseFont()
    {
        $d = $this->fontData;
        $numTables = self::u16($d, 4);
        $tables = array();
        for ($i = 0; $i < $numTables; $i++) {
            $o = 12 + $i * 16;
            $tag = substr($d, $o, 4);
            $tables[$tag] = array(self::u32($d, $o + 8), self::u32($d, $o + 12));
        }
        if (!isset($tables['head'], $tables['hhea'], $tables['maxp'], $tables['hmtx'], $tables['cmap'])) {
            throw new Exception('字体结构不完整');
        }

        $this->unitsPerEm = self::u16($d, $tables['head'][0] + 18) ?: 1000;
        $this->ascent = self::s16($d, $tables['hhea'][0] + 4);
        $this->descent = self::s16($d, $tables['hhea'][0] + 6);
        $this->numberOfHMetrics = self::u16($d, $tables['hhea'][0] + 34);
        $this->numGlyphs = self::u16($d, $tables['maxp'][0] + 4);

        $hmtx = $tables['hmtx'][0];
        $lastW = 0;
        for ($gid = 0; $gid < $this->numberOfHMetrics; $gid++) {
            $w = self::u16($d, $hmtx + $gid * 4);
            $this->advance[$gid] = $w;
            $lastW = $w;
        }
        for ($gid = $this->numberOfHMetrics; $gid < $this->numGlyphs; $gid++) {
            $this->advance[$gid] = $lastW;
        }

        $cmapOff = $tables['cmap'][0];
        $n = self::u16($d, $cmapOff + 2);
        $best = -1;
        $bestScore = -1;
        for ($i = 0; $i < $n; $i++) {
            $rec = $cmapOff + 4 + $i * 8;
            $pid = self::u16($d, $rec);
            $eid = self::u16($d, $rec + 2);
            $off = self::u32($d, $rec + 4);
            $sub = $cmapOff + $off;
            $fmt = self::u16($d, $sub);
            $score = 0;
            if ($fmt === 12 && ($pid === 3 || $pid === 0)) { $score = 100; }
            elseif ($fmt === 4 && (($pid === 3 && $eid === 1) || $pid === 0)) { $score = 80; }
            elseif ($fmt === 4) { $score = 60; }
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $sub;
                $this->cmapFormat = $fmt;
            }
        }
        if ($best < 0) {
            throw new Exception('字体缺少 Unicode 映射表');
        }

        if ($this->cmapFormat === 12) {
            $numGroups = self::u32($d, $best + 12);
            $p = $best + 16;
            for ($i = 0; $i < $numGroups; $i++) {
                $s = self::u32($d, $p);
                $e = self::u32($d, $p + 4);
                $g = self::u32($d, $p + 8);
                $this->cmap12[] = array($s, $e, $g);
                $p += 12;
            }
        } else {
            $segX2 = self::u16($d, $best + 6);
            $segCount = (int)($segX2 / 2);
            $endPos = $best + 14;
            $startPos = $endPos + $segX2 + 2;
            $deltaPos = $startPos + $segX2;
            $rangePos = $deltaPos + $segX2;
            $this->cmap4 = array(
                'segCount' => $segCount,
                'end' => $endPos,
                'start' => $startPos,
                'delta' => $deltaPos,
                'range' => $rangePos,
            );
        }
    }

    private function gidForCode($code)
    {
        $d = $this->fontData;
        if ($this->cmapFormat === 12) {
            $lo = 0;
            $hi = count($this->cmap12) - 1;
            while ($lo <= $hi) {
                $mid = ($lo + $hi) >> 1;
                list($s, $e, $g) = $this->cmap12[$mid];
                if ($code < $s) { $hi = $mid - 1; }
                elseif ($code > $e) { $lo = $mid + 1; }
                else { return $g + ($code - $s); }
            }
            return 0;
        }
        if (!$this->cmap4 || $code > 0xFFFF) { return 0; }
        $c = $this->cmap4;
        for ($i = 0; $i < $c['segCount']; $i++) {
            $end = self::u16($d, $c['end'] + $i * 2);
            if ($code > $end) { continue; }
            $start = self::u16($d, $c['start'] + $i * 2);
            if ($code < $start) { return 0; }
            $delta = self::s16($d, $c['delta'] + $i * 2);
            $rangeOff = self::u16($d, $c['range'] + $i * 2);
            if ($rangeOff === 0) {
                return ($code + $delta) & 0xFFFF;
            }
            $addr = $c['range'] + $i * 2 + $rangeOff + ($code - $start) * 2;
            $gid = self::u16($d, $addr);
            if ($gid === 0) { return 0; }
            return ($gid + $delta) & 0xFFFF;
        }
        return 0;
    }

    private function codepoints($str)
    {
        $out = array();
        $len = strlen($str);
        $i = 0;
        while ($i < $len) {
            $b = ord($str[$i]);
            if ($b < 0x80) { $out[] = $b; $i++; }
            elseif (($b & 0xE0) === 0xC0 && $i + 1 < $len) {
                $out[] = (($b & 0x1F) << 6) | (ord($str[$i + 1]) & 0x3F);
                $i += 2;
            } elseif (($b & 0xF0) === 0xE0 && $i + 2 < $len) {
                $out[] = (($b & 0x0F) << 12) | ((ord($str[$i + 1]) & 0x3F) << 6) | (ord($str[$i + 2]) & 0x3F);
                $i += 3;
            } elseif (($b & 0xF8) === 0xF0 && $i + 3 < $len) {
                $out[] = (($b & 0x07) << 18) | ((ord($str[$i + 1]) & 0x3F) << 12) | ((ord($str[$i + 2]) & 0x3F) << 6) | (ord($str[$i + 3]) & 0x3F);
                $i += 4;
            } else { $i++; }
        }
        return $out;
    }

    private function charWidth($code, $gid, $size)
    {
        $w = isset($this->advance[$gid]) ? $this->advance[$gid] : $this->unitsPerEm;
        return $w / $this->unitsPerEm * $size;
    }

    private function textWidth($str, $size)
    {
        $w = 0;
        foreach ($this->codepoints($str) as $cp) {
            $gid = $this->gidForCode($cp);
            if (!$gid) { $gid = $this->gidForCode(0x3F); }
            $w += $this->charWidth($cp, $gid, $size);
        }
        return $w;
    }

    private function drawText(&$buf, $x, $y, $size, $str, $maxWidth = 0)
    {
        $buf .= "0 0 0 rg\n";
        $used = 0;
        foreach ($this->codepoints($str) as $cp) {
            $gid = $this->gidForCode($cp);
            if (!$gid) { $gid = $this->gidForCode(0x3F); }
            if (!$gid) { continue; }
            $w = $this->charWidth($cp, $gid, $size);
            if ($maxWidth > 0 && $used + $w > $maxWidth) { break; }
            $buf .= 'BT /F1 ' . $size . ' Tf 1 0 0 1 ' . sprintf('%.2f', $x + $used) . ' ' . sprintf('%.2f', $y) . ' Tm <' . sprintf('%04X', $gid) . "> Tj ET\n";
            $used += $w;
        }
    }

    private function truncateToWidth($str, $size, $maxWidth)
    {
        $out = '';
        $used = 0;
        foreach ($this->codepoints($str) as $cp) {
            $ch = $this->utf8Chr($cp);
            $gid = $this->gidForCode($cp);
            if (!$gid) { $gid = $this->gidForCode(0x3F); }
            $w = $this->charWidth($cp, $gid, $size);
            if ($used + $w > $maxWidth) {
                return $out . '...';
            }
            $out .= $ch;
            $used += $w;
        }
        return $out;
    }

    private function utf8Chr($cp)
    {
        if ($cp < 0x80) { return chr($cp); }
        if ($cp < 0x800) { return chr(0xC0 | ($cp >> 6)) . chr(0x80 | ($cp & 0x3F)); }
        if ($cp < 0x10000) { return chr(0xE0 | ($cp >> 12)) . chr(0x80 | (($cp >> 6) & 0x3F)) . chr(0x80 | ($cp & 0x3F)); }
        return chr(0xF0 | ($cp >> 18)) . chr(0x80 | (($cp >> 12) & 0x3F)) . chr(0x80 | (($cp >> 6) & 0x3F)) . chr(0x80 | ($cp & 0x3F));
    }

    /**
     * 登记一张图片，返回 PDF 资源名（如 Im1）；不支持或文件缺失返回 ''
     */
    private function registerImage($path)
    {
        if (!is_file($path)) { return ''; }
        $info = @getimagesize($path);
        if (!$info) { return ''; }
        $type = $info[2];
        if ($type !== IMAGETYPE_JPEG && $type !== IMAGETYPE_PNG) { return ''; }
        $name = 'Im' . (++$this->imageSeq);
        $this->images[$name] = array('path' => $path, 'type' => $type, 'w' => $info[0], 'h' => $info[1]);
        return $name;
    }

    private function drawImageBox(&$buf, $name, $x, $y, $boxW, $boxH)
    {
        $buf .= "0.96 0.96 0.97 rg\n";
        $buf .= sprintf('%.2f %.2f %.2f %.2f re f', $x, $y, $boxW, $boxH) . "\n";
        $buf .= "0.75 0.75 0.78 RG 0.6 w\n";
        $buf .= sprintf('%.2f %.2f %.2f %.2f re S', $x, $y, $boxW, $boxH) . "\n";

        if ($name === '' || !isset($this->images[$name])) {
            $tw = $this->textWidth('未上传', 10);
            $this->drawText($buf, $x + ($boxW - $tw) / 2, $y + $boxH / 2 - 4, 10, '未上传');
            return;
        }
        $iw = $this->images[$name]['w'];
        $ih = $this->images[$name]['h'];
        $scale = min($boxW / $iw, $boxH / $ih);
        $dw = $iw * $scale;
        $dh = $ih * $scale;
        $dx = $x + ($boxW - $dw) / 2;
        $dy = $y + ($boxH - $dh) / 2;
        $buf .= "q\n" . sprintf('%.2f 0 0 %.2f %.2f %.2f cm', $dw, $dh, $dx, $dy) . "\n/" . $name . " Do\nQ\n";
    }

    /**
     * 一人一页：资料 + 三张照片
     * $people = array(array('name'=>..., 'fields'=>array(array('姓名','张'),...), 'photos'=>array(array('label'=>'银行卡照片','path'=>...),...)), ...)
     */
    public function buildMemberPages($title, $meta, $people)
    {
        if (!$people) { $people = array(array('name' => '', 'fields' => array(), 'photos' => array())); }

        foreach ($people as $p) {
            $buf = "q\n";

            $head = $title . ($p['name'] !== '' ? ' · ' . $p['name'] : '');
            $tw = $this->textWidth($head, 17);
            $this->drawText($buf, ($this->pageW - $tw) / 2, $this->pageH - 40, 17, $head);
            $this->drawText($buf, $this->margin, $this->pageH - 60, 9, $meta);

            /* 资料区：两列成对展示 */
            $pairs = array_chunk($p['fields'], 2);
            $y = $this->pageH - 95;
            foreach ($pairs as $row) {
                $second = isset($row[1]) ? $row[1] : null;
                $this->drawText($buf, 32, $y, 10, $row[0][0]);
                $this->drawText($buf, 112, $y, 10, (string)$row[0][1], 290);
                if ($second) {
                    $this->drawText($buf, 440, $y, 10, $second[0]);
                    $this->drawText($buf, 520, $y, 10, (string)$second[1], 290);
                }
                $buf .= "0.9 0.9 0.92 RG 0.4 w\n";
                $buf .= sprintf('%.2f %.2f m %.2f %.2f l S', 30, $y - 9, 812, $y - 9) . "\n";
                $y -= 28;
            }

            /* 照片区 */
            $labels = array('银行卡照片', '身份证正面', '身份证反面');
            $photos = array();
            foreach ($labels as $label) {
                $found = '';
                foreach ($p['photos'] as $ph) {
                    if ($ph['label'] === $label) { $found = $ph['path']; break; }
                }
                $photos[] = $found;
            }

            $boxW = 240;
            $boxH = 170;
            $gap = 30;
            $startX = 30;
            $boxY = 150;
            foreach ($labels as $i => $label) {
                $x = $startX + $i * ($boxW + $gap);
                $name = $photos[$i] !== '' ? $this->registerImage($photos[$i]) : '';
                $this->drawImageBox($buf, $name, $x, $boxY, $boxW, $boxH);
                $lw = $this->textWidth($label, 9);
                $this->drawText($buf, $x + ($boxW - $lw) / 2, $boxY - 16, 9, $label);
            }

            $buf .= "Q\n";
            $this->pages[] = $buf;
        }
        return $this;
    }

    /**
     * @param string $title 标题
     * @param string $meta  副标题（导出时间）
     * @param array  $headers 表头
     * @param array  $rows 数据（每行与表头等长的字符串数组）
     */
    public function buildTable($title, $meta, $headers, $rows)
    {
        $top = $this->pageH - 44;
        $tableTop = $top - 34;
        $usable = $tableTop - 34;
        $perPage = max(1, (int)floor($usable / $this->rowH) - 1);

        $chunks = array_chunk($rows, $perPage);
        if (!$chunks) { $chunks = array(array()); }

        foreach ($chunks as $pageRows) {
            $buf = '';
            $buf .= "q\n";

            /* 标题与时间 */
            $tw = $this->textWidth($title, 16);
            $this->drawText($buf, ($this->pageW - $tw) / 2, $this->pageH - 40, 16, $title);
            $this->drawText($buf, $this->margin, $this->pageH - 58, 9, $meta);

            $colX = array();
            $x = $this->margin;
            foreach ($this->cols as $w) { $colX[] = $x; $x += $w; }
            $tableW = array_sum($this->cols);

            /* 表头背景 */
            $buf .= "0.93 0.95 0.98 rg\n";
            $buf .= sprintf('%.2f %.2f %.2f %.2f re f', $this->margin, $tableTop - $this->rowH, $tableW, $this->rowH) . "\n";

            $y = $tableTop - 14;
            foreach ($headers as $i => $h) {
                if ($i >= count($this->cols)) { break; }
                $this->drawText($buf, $colX[$i] + 4, $y, 9, $h, $this->cols[$i] - 6);
            }

            /* 数据行 */
            $rowY = $tableTop - $this->rowH;
            foreach ($pageRows as $r) {
                $rowY -= $this->rowH;
                foreach ($r as $i => $v) {
                    if ($i >= count($this->cols)) { break; }
                    $text = $this->truncateToWidth((string)$v, 9, $this->cols[$i] - 6);
                    $this->drawText($buf, $colX[$i] + 4, $rowY + 5, 9, $text);
                }
            }

            /* 表格线 */
            $buf .= "0.6 0.6 0.6 RG 0.5 w\n";
            $bottom = $rowY;
            $rowsCount = count($pageRows) + 1;
            for ($i = 0; $i <= $rowsCount; $i++) {
                $ly = $tableTop - $i * $this->rowH;
                $buf .= sprintf('%.2f %.2f m %.2f %.2f l S', $this->margin, $ly, $this->margin + $tableW, $ly) . "\n";
            }
            $verticalBottom = $tableTop - $rowsCount * $this->rowH;
            $vx = $this->margin;
            for ($i = 0; $i <= count($this->cols); $i++) {
                $buf .= sprintf('%.2f %.2f m %.2f %.2f l S', $vx, $tableTop, $vx, $verticalBottom) . "\n";
                if ($i < count($this->cols)) { $vx += $this->cols[$i]; }
            }

            $buf .= "Q\n";
            $this->pages[] = $buf;
        }
        return $this;
    }

    public function output()
    {
        $objects = array();

        $pageCount = count($this->pages);
        if (!$pageCount) { $this->pages[] = ''; $pageCount = 1; }

        // 对象编号：1 Catalog, 2 Pages, 3..(2+n) Pages, 接着每页 content, 然后字体相关
        $pageObjIds = array();
        for ($i = 0; $i < $pageCount; $i++) { $pageObjIds[] = 3 + $i; }
        $contentObjIds = array();
        for ($i = 0; $i < $pageCount; $i++) { $contentObjIds[] = 3 + $pageCount + $i; }
        $fontId = 3 + $pageCount * 2;
        $cidFontId = $fontId + 1;
        $descriptorId = $fontId + 2;
        $fontFileId = $fontId + 3;

        /* 图片 XObject */
        $imageObjs = '';
        $imageId = $fontFileId + 1;
        foreach ($this->images as $name => $img) {
            $objId = $imageId++;
            $imageObjs .= ' /' . $name . ' ' . $objId . ' 0 R';
            $raw = @file_get_contents($img['path']);
            if ($raw === false) { continue; }
            if ($img['type'] === IMAGETYPE_JPEG) {
                $objects[$objId] = '<< /Type /XObject /Subtype /Image /Width ' . $img['w'] . ' /Height ' . $img['h']
                    . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($raw) . ' >>'
                    . "\nstream\n" . $raw . "\nendstream";
            } else {
                $rgb = $this->pngToRgb($raw);
                if ($rgb === null) {
                    $objects[$objId] = '<< /Type /XObject /Subtype /Image /Width 1 /Height 1 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Length 3 >>' . "\nstream\n\xFF\xFF\xFF\nendstream";
                    continue;
                }
                list($w, $h, $pixels) = $rgb;
                $gz = gzcompress($pixels, 6);
                $objects[$objId] = '<< /Type /XObject /Subtype /Image /Width ' . $w . ' /Height ' . $h
                    . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /Length ' . strlen($gz) . ' >>'
                    . "\nstream\n" . $gz . "\nendstream";
            }
        }
        $xobj = $imageObjs !== '' ? ' /XObject <<' . $imageObjs . ' >>' : '';

        $kids = array();
        foreach ($pageObjIds as $id) { $kids[] = $id . ' 0 R'; }

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Count ' . $pageCount . ' /Kids [' . implode(' ', $kids) . '] >>';

        foreach ($this->pages as $i => $content) {
            $objects[$pageObjIds[$i]] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->pageW . ' ' . $this->pageH . '] '
                . '/Resources << /Font << /F1 ' . $fontId . ' 0 R >>' . $xobj . ' >> /Contents ' . $contentObjIds[$i] . ' 0 R >>';
            $gz = gzcompress($content, 6);
            $objects[$contentObjIds[$i]] = '<< /Length ' . strlen($gz) . ' /Filter /FlateDecode >>' . "\nstream\n" . $gz . "\nendstream";
        }

        $objects[$fontId] = '<< /Type /Font /Subtype /Type0 /BaseFont /SimHei /Encoding /Identity-H /DescendantFonts [' . $cidFontId . ' 0 R] >>';
        $objects[$cidFontId] = '<< /Type /Font /Subtype /CIDFontType2 /BaseFont /SimHei '
            . '/CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> '
            . '/FontDescriptor ' . $descriptorId . ' 0 R /DW 1000 /CIDToGIDMap /Identity >>';
        $objects[$descriptorId] = '<< /Type /FontDescriptor /FontName /SimHei /Flags 4 '
            . '/FontBBox [0 ' . $this->descent . ' ' . $this->unitsPerEm . ' ' . $this->ascent . '] '
            . '/ItalicAngle 0 /Ascent ' . $this->ascent . ' /Descent ' . $this->descent . ' /CapHeight 700 /StemV 80 '
            . '/FontFile2 ' . $fontFileId . ' 0 R >>';

        $gzFont = $this->compressedFont();
        $objects[$fontFileId] = '<< /Length ' . strlen($gzFont) . ' /Length1 ' . strlen($this->fontData) . ' /Filter /FlateDecode >>' . "\nstream\n" . $gzFont . "\nendstream";

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = array();
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $maxId = max(array_keys($objects));
        $pdf .= 'xref' . "\n0 " . ($maxId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id <= $maxId; $id++) {
            $pdf .= sprintf('%010d 00000 n ', isset($offsets[$id]) ? $offsets[$id] : 0) . "\n";
        }
        $pdf .= 'trailer << /Size ' . ($maxId + 1) . ' /Root 1 0 R >>' . "\n";
        $pdf .= 'startxref' . "\n" . $xrefPos . "\n%%EOF";
        return $pdf;
    }

    /**
     * PNG 解码为 RGB（8 位、非隔行），透明部分合成白底
     */
    private function pngToRgb($data)
    {
        if (substr($data, 0, 8) !== "\x89PNG\r\n\x1a\n") { return null; }
        $pos = 8;
        $len = strlen($data);
        $w = 0;
        $h = 0;
        $depth = 0;
        $ctype = -1;
        $interlace = 0;
        $idat = '';
        $plte = '';
        $trns = '';
        while ($pos + 8 <= $len) {
            $clen = self::u32($data, $pos);
            $ctypeTag = substr($data, $pos + 4, 4);
            $chunk = substr($data, $pos + 8, $clen);
            if ($ctypeTag === 'IHDR') {
                $w = self::u32($chunk, 0);
                $h = self::u32($chunk, 4);
                $depth = ord($chunk[8]);
                $ctype = ord($chunk[9]);
                $interlace = ord($chunk[12]);
            } elseif ($ctypeTag === 'IDAT') {
                $idat .= $chunk;
            } elseif ($ctypeTag === 'PLTE') {
                $plte = $chunk;
            } elseif ($ctypeTag === 'tRNS') {
                $trns = $chunk;
            } elseif ($ctypeTag === 'IEND') {
                break;
            }
            $pos += 12 + $clen;
        }
        $map = array(0 => 1, 2 => 3, 3 => 1, 4 => 2, 6 => 4);
        if ($depth !== 8 || $interlace !== 0 || !isset($map[$ctype]) || $w <= 0 || $h <= 0) { return null; }

        $c = $map[$ctype];
        $raw = @gzuncompress($idat);
        if ($raw === false) { return null; }
        $stride = $w * $c;
        if (strlen($raw) < ($stride + 1) * $h) { return null; }

        $out = '';
        $prev = str_repeat("\0", $stride);
        $p = 0;
        for ($y = 0; $y < $h; $y++) {
            $ft = ord($raw[$p++]);
            $line = substr($raw, $p, $stride);
            $p += $stride;
            if ($ft === 1) {
                for ($i = $c; $i < $stride; $i++) {
                    $line[$i] = chr((ord($line[$i]) + ord($line[$i - $c])) & 0xFF);
                }
            } elseif ($ft === 2) {
                for ($i = 0; $i < $stride; $i++) {
                    $line[$i] = chr((ord($line[$i]) + ord($prev[$i])) & 0xFF);
                }
            } elseif ($ft === 3) {
                for ($i = 0; $i < $stride; $i++) {
                    $a = $i >= $c ? ord($line[$i - $c]) : 0;
                    $b = ord($prev[$i]);
                    $line[$i] = chr((ord($line[$i]) + intdiv($a + $b, 2)) & 0xFF);
                }
            } elseif ($ft === 4) {
                for ($i = 0; $i < $stride; $i++) {
                    $a = $i >= $c ? ord($line[$i - $c]) : 0;
                    $b = ord($prev[$i]);
                    $cc = $i >= $c ? ord($prev[$i - $c]) : 0;
                    $pa = abs($b - $cc);
                    $pb = abs($a - $cc);
                    $pc = abs($a + $b - 2 * $cc);
                    if ($pa <= $pb && $pa <= $pc) { $pr = $a; }
                    elseif ($pb <= $pc) { $pr = $b; }
                    else { $pr = $cc; }
                    $line[$i] = chr((ord($line[$i]) + $pr) & 0xFF);
                }
            }

            for ($x = 0; $x < $w; $x++) {
                $o = $x * $c;
                if ($c === 1) {
                    if ($ctype === 3) {
                        $idx = ord($line[$o]);
                        $r = isset($plte[$idx * 3]) ? ord($plte[$idx * 3]) : 255;
                        $g = isset($plte[$idx * 3 + 1]) ? ord($plte[$idx * 3 + 1]) : 255;
                        $b = isset($plte[$idx * 3 + 2]) ? ord($plte[$idx * 3 + 2]) : 255;
                        $a = isset($trns[$idx]) ? ord($trns[$idx]) : 255;
                        if ($a < 255) {
                            $r = (int)(($r * $a + 255 * (255 - $a)) / 255);
                            $g = (int)(($g * $a + 255 * (255 - $a)) / 255);
                            $b = (int)(($b * $a + 255 * (255 - $a)) / 255);
                        }
                        $out .= chr($r) . chr($g) . chr($b);
                    } else {
                        $v = ord($line[$o]);
                        $out .= chr($v) . chr($v) . chr($v);
                    }
                } elseif ($c === 2) {
                    $v = ord($line[$o]);
                    $a = ord($line[$o + 1]);
                    $v = (int)(($v * $a + 255 * (255 - $a)) / 255);
                    $out .= chr($v) . chr($v) . chr($v);
                } else {
                    $r = ord($line[$o]);
                    $g = ord($line[$o + 1]);
                    $b = ord($line[$o + 2]);
                    if ($c === 4) {
                        $a = ord($line[$o + 3]);
                        if ($a < 255) {
                            $r = (int)(($r * $a + 255 * (255 - $a)) / 255);
                            $g = (int)(($g * $a + 255 * (255 - $a)) / 255);
                            $b = (int)(($b * $a + 255 * (255 - $a)) / 255);
                        }
                    }
                    $out .= chr($r) . chr($g) . chr($b);
                }
            }
            $prev = $line;
        }
        return array($w, $h, $out);
    }

    private function compressedFont()
    {
        $cache = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'jg_simhei_' . md5($this->fontPath . filemtime($this->fontPath)) . '.bin';
        if (is_file($cache)) {
            $data = @file_get_contents($cache);
            if ($data !== false && strlen($data) > 1000) { return $data; }
        }
        $gz = gzcompress($this->fontData, 6);
        @file_put_contents($cache, $gz);
        return $gz;
    }
}
