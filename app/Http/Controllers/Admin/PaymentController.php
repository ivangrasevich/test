<?php
declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\Payment; use Illuminate\Http\Request;
use App\Enums\PaymentStatusEnum;
use Illuminate\Contracts\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\Foundation\Application;

final class PaymentController extends Controller
{
    public string $module = 'payments';

    public function index(Request $request): View|Factory|Application
    {
        $perPage = (int) $request->get('per_page', 20);

        $query = Payment::query()
            ->with(['beneficiaryAccount.beneficiary', 'magmaPaymentRequest'])
            ->orderByDesc('id');

        $payments = $query->paginate($perPage)->withQueryString();

        return $this->view('admin.views.' . $this->module . '.index', [
            'payments' => $payments,
        ]);
    }

    /**
     * 1) Просмотр платежа с бенефициаром и аккаунтом.
     */
    public function show(Payment $payment): View|Factory|Application
    {
        $payment->load([
            'magmaPaymentRequest',
            'beneficiaryAccount.beneficiary',
        ]);

        return $this->view('admin.views.' . $this->module . '.show', [
            'payment' => $payment,
        ]);
    }

    /**
     * 2) Форма редактирования Payment.
     * Меняем только поля Payment, а не бенефициара.
     */
    public function edit(Payment $payment): View|Factory|Application
    {
        $payment->load([
            'magmaPaymentRequest',
            'beneficiaryAccount.beneficiary',
        ]);

        // Можно добавить guard по статусу, если надо:
        // if ($payment->status !== PaymentStatusEnum::ON_REVIEW->value) { ... }

        return $this->view('admin.views.' . $this->module . '.edit', [
            'payment' => $payment,
        ]);
    }

    /**
     * 2) Обновление Payment.
     */
    public function update(Request $request, Payment $payment): RedirectResponse
    {
        // Разрешаем редактировать только в статусе ON_REVIEW
        if ($payment->status !== PaymentStatusEnum::ON_REVIEW->value) {
            $this->notify()->addError('Платёж нельзя редактировать в текущем статусе.');

            return redirect()
                ->route('admin.' . $this->module . '.show', $payment);
        }

        // Обновляем только “разрешённые” поля (foreign keys и ifx-поля не трогаем)
        $payment->fill($request->all())->save();
        $payment->save();

        $this->notify()->addUpdated($this->module);

        return redirect()
            ->route('admin.' . $this->module . '.show', $payment);
    }

//    /**
//     * 3) Аппрув платежа и отправка в IFX.
//     */
//    public function approve(
//        Payment $payment,
//        ApprovePaymentUseCase $useCase
//    ): RedirectResponse {
//        // Разрешаем аппрувить только ON_REVIEW
//        if ($payment->status !== PaymentStatusEnum::ON_REVIEW->value) {
//            $this->notify()->addError('Платёж нельзя отправить в IFX в текущем статусе.');
//
//            return redirect()
//                ->route('admin.' . $this->module . '.show', $payment);
//        }
//
//        try {
//            $useCase->execute($payment->id);
//
//            $this->notify()->addSuccess('Платёж отправлен в IFX на создание.');
//
//            return redirect()
//                ->route('admin.' . $this->module . '.show', $payment);
//        } catch (\Throwable $e) {
//            report($e);
//
//            $this->notify()->addError('Не удалось отправить платёж в IFX: ' . $e->getMessage());
//
//            return redirect()
//                ->route('admin.' . $this->module . '.show', $payment);
//        }
//    }
}
