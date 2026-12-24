# البداية السريعة (بالعربي)

دليل قصير يوصّلك من الصفر لأول دفعة. التفاصيل الكاملة في [README](README.md). النسخة الإنجليزية: [docs/quickstart.md](../quickstart.md).

> **النسخة تجريبية (EXPERIMENTAL).** اللي اتجرب على خدمة حقيقية عند مزوّد هو **Kashier** (صفحة الدفع والاسترداد) و**Paymob** (إنشاء الجلسة وتوقيع الـ redirect) بس. Geidea وفوري متجربين على بيانات مسجلة، ودرايفر manual متجرب بمجموعة الاختبارات. ماتستلمش فلوس حقيقية لحد ما تجرب بنفسك.

## 1. التثبيت

```bash
composer require elbanbydev/paykit
php artisan paykit:install --gateway=paymob
```

`paykit:install` بينشر الإعداد، وبيعرض عليك تعمل الجداول، وبيطبع متغيّرات البيئة للبوابة دي ومعاها رابط الـ callback اللي تسجّله عندها. مفيش مفاتيح افتراضية ولا حسابات تجريبية جوه الباكدج.

## 2. الإعداد

في `.env`، حط بيانات البوابة اللي عندك حساب عليها. مثال Paymob:

```env
PAYKIT_GATEWAY=paymob
PAYMOB_SECRET_KEY=sk_test_...
PAYMOB_PUBLIC_KEY=pk_test_...
PAYMOB_HMAC_SECRET=...
PAYMOB_INTEGRATION_IDS=5123456
PAYMOB_NOTIFICATION_URL=https://your-app.test/paykit/webhooks/paymob
PAYMOB_REDIRECTION_URL=https://your-app.test/checkout/done
```

كل بوابة ليها قسم في `config/paykit.php` بالقيم المطلوبة بالظبط. قبل أول دفعة شغّل:

```bash
php artisan paykit:check
```

بيطبع سطر لكل درايفر: `ok`، أو `missing` مع المفتاح الناقص واسم متغير البيئة. وبيحذّر كمان من الإعدادات غير الآمنة (روابط HTTP عادية، مخزن idempotency أو dedupe مؤقت، إيصالات على disk عام، وراوت webhook من غير throttle).

## 3. أول دفعة

```php
use Paykit\Data\Customer;
use Paykit\Data\Money;
use Paykit\Data\PaymentRequest;
use Paykit\Facades\Paykit;

$session = Paykit::createPayment(new PaymentRequest(
    reference: 'ORDER-1042',
    amount: Money::of('250.00', 'EGP'),   // بيتخزن 25000 قرش
    customer: new Customer(
        firstName: 'Ahmed',
        lastName: 'Ali',
        phone: '+201000000000',
    ),
    idempotencyKey: 'order-1042-attempt-1',
));

return redirect()->away($session->checkoutUrl);
```

- المبلغ `Money` بيتخزن أعداد صحيحة بالقروش: 250.00 جنيه = 25000.
- `PaymentSession` فيها `orderId` و`checkoutUrl`. خزّن الـ reference والـ order id مع الأوردر، ده اللي بيرجع في الـ callback.
- لو أعدت بنفس `idempotencyKey`، هترجع نفس الجلسة والبوابة مش هتتكلم تاني.

عايز تتأكد إن المفاتيح شغالة فعلاً؟ `php artisan paykit:smoke` بيعمل دفعة حقيقية واحدة على البوابة (بتحجز صفحة دفع بس، مفيش فلوس بتتحرك في الخطوة دي).

## 4. الـ callbacks

الباكدج بيسجّل `POST /paykit/webhooks/{gateway}` لوحده (المسار بيتغير من `paykit.webhooks.path`). وجّه `notification_url` بتاع البوابة عليه.

**مفيش callback بيتقرأ قبل ما التوقيع يطابق.** توقيع غلط = رفض، من غير تخمين. والتكرار بيتفلتر: نفس العملية بتتبعت لكودك مرة واحدة. ولو callback أقدم من واحد اتعالج وصل، مش هيرجّع الأوردر لحالة أقدم.

بتسمع النتيجة عن طريق الأحداث:

```php
use Illuminate\Support\Facades\Event;
use Paykit\Events\PaymentSucceeded;

Event::listen(function (PaymentSucceeded $event) {
    $event->event->reference;        // 'ORDER-1042'
    $event->event->amount->minor;    // 25000
    $event->event->transactionId;    // رقم العملية عند البوابة
});
```

- `Paykit\Events\PaymentSucceeded` — الدفع نجح.
- `Paykit\Events\PaymentFailed` — الدفع فشل أو اترفض.

**اتأكد من المبلغ قبل ما تسلّم.** `$event->event->matchesAmount(new Money($order->total_minor, $order->currency))` بتقارن المبلغ والعملة بأوردرك إنت. أي callback بمبلغ أوردر تاني بيعدّي التوقيع؛ لكن مابيعدّيش الشيك ده. وPaykit مابيخزّنش أوردرات، فمفيش حد تاني يقدر يعمل المقارنة دي بدالك.

`redirection_url` اللي العميل بيرجع عليها **مش موقّعة** وأي حد يقدر يفتحها: ماتحدّثش حالة الأوردر منها أبدًا، الحالة بتتغير من الـ webhook المتحقق منه بس.

## 5. الاسترداد

الاسترداد بيمشي على نفس الدرايفر اللي خد الدفعة، ومتوجّه بالمعرّف اللي الدرايفر إداهولك: الـ transaction id اللي جه في الـ callback، أو الـ order id اللي جه مع الجلسة.

```php
use Paykit\Data\Money;
use Paykit\Data\RefundRequest;

// الدفعة كلها: من غير مبلغ.
$result = Paykit::refund(RefundRequest::forTransaction($event->event->transactionId));

// جزء منها: مبلغ بأصغر وحدة، وبنفس العملة.
$result = Paykit::refund(RefundRequest::forTransaction(
    $event->event->transactionId,
    Money::of('50.00', 'EGP'),
));

$result->succeeded();   // خلص عند البوابة
$result->pending();     // اتقبل، والبوابة هتأكده بعدين
```

- **من غير مبلغ يعني الدفعة كلها.** الاسترداد الجزئي محتاج مبلغ، وPaykit مابيحطش سقف من عنده: البوابة بترفض أي مبلغ أكبر من الباقي من الدفعة، والرفض ده بيرجع `GatewayException` ومعاها رسالة البوابة نفسها.
- **بوابات كتير بترد الاسترداد آسنكرون.** `pending()` إجابة حقيقية مش فشل: البوابة بتأكد استلام الاسترداد وبعدين تأكده، والتأكيد بيوصل كـ `PaymentRefunded` على الـ webhook. اتعامل مع الاسترداد الـ pending على إنه مش خلص ولسه مافشلش.
- **مش كل الدرايفرات بتسترد.** `Paykit::refund()` بيرمي `UnsupportedOperationException` لو الدرايفر مايعرفش يسترد، بدل ما يدّعي. جدول الدرايفرات في [README](README.md) بيقول مين يقدر، والدرايفر اليدوي مش واحد منهم - الرجوع في تحويل اتقبل حاجة هو مش بيعملها.

## 6. فودافون كاش وإنستاباي (درايفر manual)

مفيش محفظة مصرية بتنشر API تجار معلن، فالدرايفر ده بيعمل الجزء اليدوي صح:

1. `Paykit::createPayment($request->withMethod('vodafone_cash'), 'manual')` بيرجع **مرجع** محدش يقدر يخمّنه وحساب التحويل (رقم المحفظة أو عنوان إنستاباي) والمبلغ، تعرضهم للعميل.
2. العميل بيحوّل المبلغ بالظبط وبيرفع صورة الإيصال على راوت الإثبات.
3. حد من فريقك بيراجع من **اللوحة** (`/paykit/manual/panel`) ويوافق أو يرفض. الموافقة بتطلق نفس `PaymentSucceeded` بتاع البوابات.

الدرايفر ده محتاج الجدولين بتوعه. `paykit:install` بيعملهم، و`php artisan migrate` بتعمل نفس الحاجة بإيدك - الـ service provider بيحمّل ملفات الميجريشن بنفسه. وانشرهم (`--tag=paykit-migrations`) بس لو عايز تعدّل فيهم.

واللوحة **مقفولة افتراضيًا**: راوتاتها بتتسجل بس لما `panel.ability` يسمّي Gate ability، وكل طلب لازم يعدي الـ ability دي. إنك تعرّف الـ gate مش كفاية - لازم تسمّيها كمان:

```php
Gate::define('manage-payments', fn ($user) => $user->is_admin);
```

```env
PAYKIT_MANUAL_PANEL_ABILITY=manage-payments
```

لو سيبتها فاضية، راوتات اللوحة مش بتتسجل خالص، وده الفشل اللي بيبان كأنه 404 من غير تفسير. و`php artisan paykit:install --gateway=manual` بيطبع نفس التحذير.

محدش يقدر يغيّر المبلغ من الفورم، والإيصالات على disk خاص مبتتعرضش من URL عام.

## 7. لو حاجة مش واضحة

- الشرح الكامل لكل درايفر وكل إعداد: [README](README.md).
- نتائج التجربة على sandboxes البوابات بالظبط: [sandboxes.md](sandboxes.md).
- مراجعة الأمان والتهديدات اللي اتجربت: [threat-model.md](threat-model.md) و[security-audit.md](security-audit.md).
