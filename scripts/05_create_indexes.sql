-- Indexes for better performance
CREATE INDEX IF NOT EXISTS idx_stories_author_id ON public.stories(author_id);
CREATE INDEX IF NOT EXISTS idx_stories_status ON public.stories(status);
CREATE INDEX IF NOT EXISTS idx_stories_genre ON public.stories(genre);
CREATE INDEX IF NOT EXISTS idx_stories_created_at ON public.stories(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_stories_view_count ON public.stories(view_count DESC);
CREATE INDEX IF NOT EXISTS idx_stories_like_count ON public.stories(like_count DESC);

CREATE INDEX IF NOT EXISTS idx_chapters_story_id ON public.chapters(story_id);
CREATE INDEX IF NOT EXISTS idx_chapters_story_chapter ON public.chapters(story_id, chapter_number);

CREATE INDEX IF NOT EXISTS idx_likes_user_id ON public.likes(user_id);
CREATE INDEX IF NOT EXISTS idx_likes_story_id ON public.likes(story_id);

CREATE INDEX IF NOT EXISTS idx_comments_story_id ON public.comments(story_id);
CREATE INDEX IF NOT EXISTS idx_comments_chapter_id ON public.comments(chapter_id);
CREATE INDEX IF NOT EXISTS idx_comments_user_id ON public.comments(user_id);

CREATE INDEX IF NOT EXISTS idx_follows_follower_id ON public.follows(follower_id);
CREATE INDEX IF NOT EXISTS idx_follows_following_id ON public.follows(following_id);

CREATE INDEX IF NOT EXISTS idx_reading_progress_user_id ON public.reading_progress(user_id);
CREATE INDEX IF NOT EXISTS idx_reading_progress_story_id ON public.reading_progress(story_id);

-- Text search indexes
CREATE INDEX IF NOT EXISTS idx_stories_title_search ON public.stories USING gin(to_tsvector('english', title));
CREATE INDEX IF NOT EXISTS idx_stories_description_search ON public.stories USING gin(to_tsvector('english', description));
CREATE INDEX IF NOT EXISTS idx_profiles_username_search ON public.profiles USING gin(to_tsvector('english', username));
