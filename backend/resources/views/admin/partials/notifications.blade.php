<div class="notif" id="notif"
     data-feed="{{ route('admin.notifications') }}"
     data-read-url="{{ url('admin/notifications') }}"
     data-read-all="{{ route('admin.notifications.read-all') }}"
     data-clear="{{ route('admin.notifications.clear') }}">
    <button type="button" class="icon-btn notif-btn" data-notif-toggle aria-haspopup="true" aria-expanded="false" title="Notifications">
        <x-admin.icon name="bell"/>
        <span class="notif-count" data-notif-count hidden>0</span>
    </button>
    <div class="notif-panel" data-notif-panel hidden>
        <div class="notif-head">
            <strong>Notifications</strong>
            <span class="notif-tools">
                <button type="button" class="link-btn" data-notif-read-all>Mark all read</button>
                <button type="button" class="link-btn" data-notif-clear>Clear</button>
            </span>
        </div>
        <div class="notif-list" data-notif-list>
            <p class="notif-empty">No notifications.</p>
        </div>
    </div>
</div>
