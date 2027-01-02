<?php
/**
 * @var array<string, string> $values
 * @var bool $datesFixed
 * @var int $leastCapacity
 */
?>
<label>題名（60 文字まで） <input type="text" name="title" value="{{h $values['title'] ?? '' }}" class="title" maxlength="60" placeholder="折り紙の会" required></label>
<?php if (! $datesFixed): ?>
<label>始まる日時（15 分刻み） <input type="datetime-local" name="startsAt" value="{{h $values['startsAt'] ?? '' }}" class="startsAt" step="900" required></label>
<label>終わる日時（同じ日のうち） <input type="datetime-local" name="endsAt" value="{{h $values['endsAt'] ?? '' }}" class="endsAt" step="900" required></label>
<?php endif ?>
<label>場所（100 文字まで） <input type="text" name="place" value="{{h $values['place'] ?? '' }}" class="place" maxlength="100" placeholder="図書館 会議室" required></label>
<label>定員（{{h $leastCapacity }} 人から 500 人まで） <input type="number" name="capacity" value="{{h $values['capacity'] ?? '' }}" class="capacity" min="{{h $leastCapacity }}" max="500" placeholder="10" required></label>
<label>説明（4,000 文字まで。Markdown で書けます） <textarea name="description" class="description" rows="8" maxlength="4000" placeholder="季節の花を折ります。" required>
{{h $values['description'] ?? '' }}</textarea></label>
