{!! __('Hello :name,', ['name' => $claimer->name]) !!}

{!! __(':requester (:email) would like to use an object you claimed in TestDataTool and asks you to unclaim it.', ['requester' => $requester->name, 'email' => $requester->email]) !!}

{!! __('Object') !!}: {!! $maskedName !!} ({!! $dataType !!})
@if ($claim->test_ids)
{!! __('Test IDs') !!}: {!! $claim->test_ids !!}
@endif
@if ($claim->reason)
{!! __('Reason') !!}: {!! $claim->reason !!}
@endif
@if ($note)

{!! __('Message') !!}: {!! $note !!}
@endif

{!! __('Unclaim it here when you are done with it:') !!}
{!! $url !!}

{!! __('Reply to this email to answer :requester.', ['requester' => $requester->name]) !!}
