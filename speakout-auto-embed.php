<?php
/*
Plugin Name: SpeakOut Auto Embed
Description: Custom plugin
Author: Faraz Ahmed
Author URI: http://farazthewebguy.com
*/

// block direct access
defined('ABSPATH') or die('No script kiddies please!');

// fire when post is published
function speakout_auto_embed_run_on_publish_only($ID) {	
	// allowed users
	$user = wp_get_current_user();
	$allowed_roles = array('administrator');
	//if(array_intersect($allowed_roles, $user->roles)) {
		global $wpdb, $db_petitions;
		
		// check if speakout is enabled
		if (!isset($db_petitions)) {
			return false;
		}
		
		// check post status
		if ('post' !== get_post_type($ID) || 'publish' !== get_post_status($ID)) {
			return false;
		}
		
		// is a petition?
		if(!get_field('is_a_petiton', $ID)) { 
			delete_post_meta($ID, 'speakout_auto_embed_petition_id');
			return false;
		}
		
		// petition already linked?
		//if(get_field('speakout_auto_embed_petition_id', $ID)) { 
		if(get_post_meta( $ID, 'speakout_auto_embed_petition_id', true )) {
			return false;	
		}
		
		$data = array(
			'title'                 	=> get_the_title($ID),	
			'petition_message'      	=> get_field('petition_message', $ID),	
			'address_fields'        	=> 'a:1:{i:0;s:8:"postcode";}',				
			'expires'               	=> 0,
			'expiration_date'       	=> '0000-00-00 00:00:00',
			'created_date'          	=> current_time( 'mysql', 0 ),	
			'goal'                  	=> 0,
			'sends_email'           	=> 0,	
			'requires_confirmation' 	=> 0,	
			'return_url'            	=> 0,	
			'displays_custom_field' 	=> 1,	
			'custom_field_label'    	=> 'Leave a Comment (Optional)',	
			'displays_custom_message' 	=> 0,	
			'displays_optin'        	=> 1,	
			'optin_label'           	=> 'Display My Name and Comment',	
			'is_editable'           	=> 0
		);
		
		$format = array('%s', '%s', '%s', '%d', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%s', '%d', '%d', '%s', '%d');
		$wpdb->insert($db_petitions, $data, $format);
		$petition_id = $wpdb->insert_id;
		
		update_post_meta($ID, 'speakout_auto_embed_petition_id', $petition_id);
	//}
		
}
add_action('acf/save_post', 'speakout_auto_embed_run_on_publish_only', 99);

// attach petition to single post
function speakout_auto_embed_added_page_content($content) {
	$is_a_petiton = get_field('is_a_petiton');
	//$speakout_auto_embed_petition_id = get_field('speakout_auto_embed_petition_id');
	$speakout_auto_embed_petition_id = get_post_meta( get_the_ID(), 'speakout_auto_embed_petition_id', true );
	
	if ($is_a_petiton) {
		if (!$speakout_auto_embed_petition_id) {
			$speakout_auto_embed_petition_id = 390;
		}
		if (is_single() && in_the_loop() && is_main_query() && $speakout_auto_embed_petition_id) {
			$content = '<div class="signaturecount">[signaturecount id="'.$speakout_auto_embed_petition_id.'"] Signatures Collected</div>
	<div class="speakout">[emailpetition id="'.$speakout_auto_embed_petition_id.'"]</div>'.$content;
		}
	}
	
	return $content;
}
add_filter('the_content', 'speakout_auto_embed_added_page_content');