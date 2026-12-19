<?php 	// Cratos: Importing Authuser

	$qm_auth = small_query("SELECT col2 as pid, col3 as authuser, col4 as vcode 
							FROM uts_temp_".$uid." WHERE col1 = 'uta_auth_user' AND col2 = '".$playerid."' 
							ORDER BY vcode DESC LIMIT 0,1");
	
	$authuser = ""; $authpid=0; $vcode=0;  
	if ($qm_auth!=Null)
	{
		$authuser = addslashes(trim($qm_auth['authuser']));
		if (substr($authuser,-1) == chr(174)) $authuser = substr($authuser,0,-1);
		$authpid = $qm_auth['pid'];
		$vcode = $qm_auth['vcode'];
	}
	else
	{
		$authuser = "";
		$vcode = 0;				
	}
		
	// VCode:
	// 0: not verified
	// 1: Player verified, Clan not verified
	// 2: Player verified and Clan verified
	if ($vcode > 0 && $authuser!="")
	{
		// Authuser: Add an '®' at end of sanitized playername
		$playername = $authuser . chr(174);	
	}
	else
	{ 
		// NO Authuser: don't allow '®' at end of playername (replace with 'R')
		if (substr($playername,-1) == chr(174)) $playername = substr($playername,0,-1) . "R"; 
	}																
	// Timo: Importing additional discord auth user info
	$discordId = -1; $discordUTARef = -1; $pid = -1;$discordCapped = false;
	$qm_auth = small_query("SELECT `col2` as `pid`, `col3` as `did` FROM `uts_temp_".$uid."` WHERE `col1` = 'uta_auth_did' AND `col2` = '".$playerid."' LIMIT 0,1;"); 
	if ($qm_auth!=Null)
	{
		$discordId = addslashes(trim($qm_auth['did']));
	}
	$qm_auth = small_query("SELECT `col2` as `pid`, `col3` as `ref` FROM `uts_temp_".$uid."` WHERE `col1` = 'uta_auth_ref' AND `col2` = '".$playerid."' LIMIT 0,1;"); 
	if ($qm_auth!=Null)
	{
		$discordUTARef = addslashes(trim($qm_auth['ref']));
	}
	$qm_auth = small_query("SELECT `col2` as `pid`, `col3` as `cap` FROM `uts_temp_".$uid."` WHERE `col1` = 'uta_auth_cap' AND `col2` = '".$playerid."' LIMIT 0,1;"); 
	if ($qm_auth!=Null)
	{
		$discordCapped = addslashes(trim($qm_auth['cap']));
	}
	if ($discordId > 0)
	{
		// Look-up pid value for discordId in discord_players table
		$insertDiscordPlayer = true;
		$qm_player = small_query("SELECT `pid`, `did`, `fid` FROM `uts_discord_players` WHERE (`did` = '".$discordId."' or `fid` = '".$discordUTARef."') LIMIT 0,1;");
		if ($qm_player!=Null)
		{
			$pid  = $qm_player['pid'];
			$discordId = $qm_player['did'];
			$discordUTARef = $qm_player['fid'];
			$insertDiscordPlayer = false;
		}
		// look-up pid value by name
		if ($pid <= 0)
		{
			$r_pid = small_query("SELECT `id` FROM `uts_pinfo` WHERE `name` = '".$playername."';");
			if ($r_pid)
			{
				$pid = $r_pid['id'];
			}
		}
		else
		{
			// look-up player name by pid in uts_pinfo table, use legacy naming where present
			$r_pid = small_query("SELECT `name` FROM `uts_pinfo` WHERE `id` = '".$pid."';");
			if ($r_pid)
			{
				$playername = $r_pid['name'];
			}
		}
		if ($discordUTARef == -1)
			$discordUTARef = 0;
		if ($insertDiscordPlayer && $pid > 0)
		{
			
			mysql_query("INSERT INTO `uts_discord_players` (`pid`, `did`, `fid`, `username`) VALUES ('".$pid."','".$discordUTARef."','".$discordId."', '".$playername."');") or die("uta_discord_players INSERT; ".mysql_error());
		}
		else
		{
			mysql_query("UPDATE `uts_discord_players` SET `username` = '".$playername."', `fid` = '".$discordUTARef."' WHERE `did` = '".$discordId."' LIMIT 1;") or die("uta_discord_players UPDATE; ".mysql_error());
		}
	}
