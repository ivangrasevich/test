<ul class="nav nav-pills mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $currentGroup === 'review' ? 'active' : '' }}"
           href="{{ route('admin.payments.index', array_merge(request()->except('page'), ['group' => 'review'])) }}">
            To review / Failed
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $currentGroup === 'processed' ? 'active' : '' }}"
           href="{{ route('admin.payments.index', array_merge(request()->except('page'), ['group' => 'processed'])) }}">
            Processed
        </a>
    </li>
</ul>
