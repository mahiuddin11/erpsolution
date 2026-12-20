@php
    $num = isset($countNum) ? $countNum + 1 : 0;
    $selected = isset($selectVal) ? $selectVal : 0;

    $hiddenIds = [
        1, // ASSETS (root)
        4,
        5,
        6,
        3, // ADVANCE, DEPOSITS AND PRE-PAYMENTS
        9, // Equity & Liabilities (root)
        17, // INCOME (root)
        21, // EXPENSES (root)
        14,
        16,
    ];

    $skip = array_unique(array_merge($skip ?? [], $hiddenIds));
    $parentName = $parentName ?? '';
    $listIds = collect($setAccounts)->pluck('id')->all();
@endphp

@foreach ($setAccounts as $account)
    @php
        $bank = 'false';
        if (isset($account->parent) && $account->parent->unique_identifier == 8) {
            $bank = 'true';
        }

        $childIds = $account->subAccount->pluck('id')->all();
        $childrenInList = count(array_intersect($childIds, $listIds)) > 0;
    @endphp

    @if (!in_array($account->id, $skip))
        <option {{ $selected == $account->id ? 'selected' : '' }} is_bank="{{ $bank }}"
            value="{{ $account->id }}">
            {{ $account->account_name }}
            {{ $account->account_code }} {{ $account->bank_name }}
        </option>
    @endif

    @if ($account->subAccount->isNotEmpty() && !$childrenInList)
        <x-account :setAccounts="$account->subAccount" :skip="$skip" :selectVal="$selected" :countNum="$num" :parentName="$account->account_name" />
    @endif
@endforeach
