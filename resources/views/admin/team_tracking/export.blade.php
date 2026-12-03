<!--<!DOCTYPE html>-->
<!--<html>-->
<!--<head>-->
<!--    <title>Team Tree</title>-->
<!--    <style>-->
<!--        body { font-family: sans-serif; text-align: center; }-->

<!--            .org-chart {-->
<!--    text-align: center;-->
<!--    padding: 30px;-->
<!--}-->

/* Nodes */
<!--.node {-->
<!--    display: inline-block;-->
<!--    padding: 12px 20px;-->
<!--    border: 2px solid #333;-->
<!--    border-radius: 5px;-->
<!--    background: #fff;-->
<!--    min-width: 180px;-->
<!--    margin: 10px;-->
<!--}-->

/* Main Team */
<!--.main-node {-->
<!--    font-weight: bold;-->
<!--    font-size: 18px;-->
<!--}-->

/* Owner */
<!--.owner-node {-->
<!--    background: #f5f5f5;-->
<!--    font-weight: bold;-->
<!--}-->

/* Directors row */
<!--.directors {-->
<!--    display: flex;-->
<!--    justify-content: center;-->
<!--    gap: 30px;-->
<!--    margin-top: 20px;-->
<!--}-->

/* Connector lines */
<!--.line {-->
<!--    width: 2px;-->
<!--    height: 30px;-->
<!--    background: #333;-->
<!--    margin: 0 auto;-->
<!--}-->
<!--    </style>-->
<!--</head>-->
<!--<body>-->

<!--    <div class="org-chart">-->
        
<!--            <div class="node main-node">-->
<!--                {{ $selectedTeam->team_title ?? '-' }}-->
<!--            </div>-->
        
<!--            <div class="line"></div>-->
        
<!--            <div class="node owner-node">-->
<!--                <strong>OWNER</strong><br>-->
<!--                {{ $owner->name ?? '' }}<br>-->
<!--                {{ $owner->phone ?? '' }}-->
<!--            </div>-->
        
<!--            <div class="line"></div>-->
            
<!--            <div class="node director-node">-->
<!--                <strong>Director</strong><br>-->
<!--                {{ $director->name ?? '' }}<br>-->
<!--                {{ $director->phone ?? '' }}-->
<!--            </div>-->
            
<!--            <div class="line"></div>-->
        
<!--            <div class="level directors">-->
        
<!--                @foreach($members as $mem)-->
<!--                    <div class="node director-node">-->
<!--                        <strong>{{ $mem->user->name }}</strong><br>-->
<!--                        {{ $mem->user->phone }}-->
<!--                    </div>-->
<!--                @endforeach-->
        
<!--            </div>-->
        
<!--        </div>-->

<!--</body>-->
<!--</html>-->

<h2>Team Tracking Report</h2>

<p><b>Team:</b> {{ $selectedTeam->team_title }}</p>

<table border="1" width="100%" cellspacing="0" cellpadding="5">
    <thead>
        <tr>
            <th>SL</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Referred By</th>
        </tr>
    </thead>

    <tbody>
        @foreach($members as $item)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $item->user->name }}</td>
            <td>{{ $item->user->email }}</td>
            <td>{{ $item->user->phone }}</td>
            <td>{{ $item->referrer->name ?? '-' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>