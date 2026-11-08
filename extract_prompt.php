<?php
$f = fopen("C:/Users/Hi/.gemini/antigravity/brain/45fc21d0-765a-4828-bdab-0ff6f1bfb338/.system_generated/logs/transcript_full.jsonl", "r");
$line = fgets($f);
fclose($f);
$data = json_decode($line, true);
file_put_contents("full_user_prompt.txt", $data['content'] ?? '');
echo "Prompt saved. Length: " . strlen($data['content'] ?? '') . "\n";
