use Illuminate\Support\Facades\Schedule;

Schedule::command('berita:sync-smkn')->daily();