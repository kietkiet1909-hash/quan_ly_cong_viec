<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Lang;
use App\Core\Request;

class LanguageController extends Controller
{
    /** GET /lang/{code}?next=/duong-dan : đổi ngôn ngữ, giữ nguyên trang hiện tại. */
    public function switch(Request $r, string $code): void
    {
        if (Lang::isValid($code)) {
            Lang::choose($code);
        }
        $this->redirect(self::safeNext($r->str('next'), '/'));
    }
}
