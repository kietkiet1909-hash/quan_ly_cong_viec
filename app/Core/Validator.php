<?php
namespace App\Core;

/**
 * Validator gọn nhẹ. Quy tắc: required|nullable|min:n|max:n|email|int|date|in:a,b|regex:/.../|confirmed
 * Trả về mảng lỗi [trường => thông báo đã dịch]. Mảng rỗng = hợp lệ.
 */
class Validator
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleStr) {
            $rulesList = is_array($ruleStr) ? $ruleStr : explode('|', $ruleStr);
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $empty = $value === null || $value === '';
            $label = __('field.' . $field);

            if (in_array('nullable', $rulesList, true) && $empty) {
                continue;
            }
            foreach ($rulesList as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $msg = null;
                switch ($name) {
                    case 'required':
                        if ($empty) $msg = __('validation.required', ['field' => $label]);
                        break;
                    case 'min':
                        if (!$empty && mb_strlen((string) $value) < (int) $arg) $msg = __('validation.min', ['field' => $label, 'min' => $arg]);
                        break;
                    case 'max':
                        if (!$empty && mb_strlen((string) $value) > (int) $arg) $msg = __('validation.max', ['field' => $label, 'max' => $arg]);
                        break;
                    case 'email':
                        if (!$empty && !filter_var($value, FILTER_VALIDATE_EMAIL)) $msg = __('validation.email', ['field' => $label]);
                        break;
                    case 'int':
                        if (!$empty && filter_var($value, FILTER_VALIDATE_INT) === false) $msg = __('validation.int', ['field' => $label]);
                        break;
                    case 'date':
                        if (!$empty) {
                            $d = \DateTime::createFromFormat('Y-m-d', (string) $value);
                            if (!$d || $d->format('Y-m-d') !== $value) $msg = __('validation.date', ['field' => $label]);
                        }
                        break;
                    case 'in':
                        if (!$empty && !in_array((string) $value, explode(',', (string) $arg), true)) $msg = __('validation.in', ['field' => $label]);
                        break;
                    case 'regex':
                        if (!$empty && !preg_match((string) $arg, (string) $value)) {
                            $msg = $field === 'username' ? __('auth.username_invalid') : __('validation.invalid', ['field' => $label]);
                        }
                        break;
                    case 'confirmed':
                        if (($data[$field . '_confirmation'] ?? null) !== ($data[$field] ?? null)) $msg = __('validation.confirmed', ['field' => $label]);
                        break;
                    case 'password':
                        if (!$empty && (mb_strlen((string) $value) < 8 || !preg_match('/[A-Za-z]/', (string) $value) || !preg_match('/\d/', (string) $value))) {
                            $msg = __('validation.password', ['field' => $label]);
                        }
                        break;
                }
                if ($msg !== null) {
                    $errors[$field] = $msg;
                    break;
                }
            }
        }
        return $errors;
    }
}
