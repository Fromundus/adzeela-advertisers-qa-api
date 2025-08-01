<p>Dear {{ $name }},</p>

@if ($status === 'Success')
    <p>This is confirmation that your payment for your adzeela subscription has been successfully processed.</p>
    <p>Amount: ${{ $amount / 100 }}</p>
@elseif ($status === 'Failed')
    <p>This is confirmation that your payment is failed. Please check if you have enough balance in your debit or you still have credit limit in credit card.</p>
    <p>Amount: ${{ $amount / 100 }}</p>
@endif

<p>Thank you for your continued support.</p>